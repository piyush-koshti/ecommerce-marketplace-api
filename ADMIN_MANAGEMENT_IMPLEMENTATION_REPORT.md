## 2 January 2027 | Customer reorders and admin navigation

Branch development, starting checkpoint 7b1ce22. All verification used local, synthetic data. No real transactions, catalogue generation, financial backfill, dependency change, commit, push or deployment.

### Changes and defects

- Find orders and Clear filters share a 48 px height. Search and status retain their original query and reset behavior. The order list now shows every line, including lines previously hidden after the third product.
- Both order views link current storefront products through the same availability query used for discovery. Names, variant descriptions, tax, quantities and prices still come from the order. Unavailable products keep their history without a dead link. Images are current previews when available.
- Buy again starts at one unit on the list and the original quantity on details. It uses the existing authenticated cart endpoint. It locks the cart and inventory, checks total quantity including existing units, rejects changed SKU or variant name, inactive or unavailable stock and nonpositive prices, and keeps seller and variant identity checks. A renamed variant requires manual review even if its ID is unchanged. The order has no independent immutable colour and size fields beyond the saved variant description and identifiers. The button locks during submission. Successful adds refresh the count, show a notification and open the bag.
- The desktop sidebar keeps server-authorized links in their original groups. Its bottom control stores the preference in local browser storage. Collapsed navigation keeps icons, active styling and hover and focus labels. The mobile drawer remains independent.
- Dashboard destinations respect the route roles and permissions. Counts without a permitted destination stay plain. The customer metric now excludes staff and seller accounts just like Customers. The new inventory threshold option includes depleted stock while preserving the prior positive-only Low stock filter. Open returns lists individual cases so two cases against one order count twice. Payouts use requested and settlements use pending. Only order links inherit overview dates and exclusive seller scope. Confirmed orders remain visible at zero.

### Files

- Controllers under app/Http/Controllers — AdminPortalController, AdminReviewController, AdminInventoryController, Storefront/DiscoveryController, Api/V1/Orders/OrderController and Api/V1/Shopping/CartController. The shared product query is in app/Models/Product.php.
- Views under resources/views — admin/portal, admin/review, admin/inventory, components/admin-shell, components/admin-icon and storefront/account/orders. Assets are resources/css/app.css, resources/css/storefront.css, resources/js/admin.js and resources/js/app.js.
- Tests — tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php, tests/admin_browser.py and tests/visit_browser.py.
- Documentation — this report, ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md, PHASE_15_FINAL_QA_REPORT.md, ADMIN_PANEL_USER_GUIDE.md, DEVELOPMENT_PROGRESS.md and CODEX_HANDOVER.txt.

### Evidence

Sequential PHPUnit passed 237 tests and 4,302 assertions in 333.724 seconds. The focused multi-seller case passed 397 assertions, included in that total. It compares each linked destination's paginator total with its card and checks exclusion of a shared order from an exclusive seller filter. Tests include denied access, ownership, changed variant and SKU, unavailable listing, price changes, invalid quantities and insufficient inventory. Pint, node --check on all six resources/js modules, the Vite production build and git diff --check passed. Vite warned that optional fontaine is absent.

Authenticated Chromium workspace checks passed at 390, 768, 1024 and 1440 px. See storage/app/admin-qa/final-ui/before (40 PNGs) and after (41 PNGs including compact.png). Each width includes the same ten page suffixes as jan01. The after fixture uses an approved product and confirmed order with an active offer to exercise links and reorders. The before fixture lacked a live offer. The after fixture adds a temporary journal cover. Both views exposed a linked thumbnail and the list image decoded successfully. The run checked permitted dashboard destinations without redirects, menu ordering, compact persistence and tooltips, responsive overflow, search and reset, linked titles, cart counts of one then two, duplicate click protection, notifications, seller registration and staff pagination.

The HTTPS browser journeys seller, address, multi, quote, no-tax, no-shipping and storefront completed against temporary fixtures. Coverage included profile rejection and approval, synthetic payout reservation, staff access, inventory, cross-seller isolation, account and address flows, guest and member checkout, pending rules, coupons, network failure, stale responses, quote expiry and shared-order isolation. The storefront run also checked navigation, filters, pagination, gallery, comparison, wishlist and cart. An initial combined staff visit assertion and a subsequent gallery selection failed intermittently. The rerun passed after separating status and count assertions, waiting for the signed-in page to settle and verifying both viewer thumbnails before selection. The original causes remain unconfirmed.

The authenticated admin matrix passed 87 route entries at 390, 768, 1024, 1440 and 1920 px, including filter expansion, active navigation and horizontal overflow checks.

The full admin browser journey passed at 390, 768 and 1440 px, including the sign-in and sign-out session checks, review decisions, filters, exports, notes and customer groups. The tests now distinguish the sidebar Products link from its dashboard counterpart, open the outer customer notes section, verify the default Catalogue group before closing it and test the compact desktop control. They retain checks for zero open groups after keyboard closure. The catalogue and gallery journey passed at the same three widths, including image management, five-image navigation, comparison, cart and seller email settings. The clothing fixture verified colour, size, unavailable combinations and exact cart offer selection. The native media test accepted 5 and 10 MiB uploads, rejected each one-byte overflow and verified that changing limits preserved saved media.

Reproduce locally from the project directory using php vendor/bin/phpunit sequentially. For Chromium run py -3.13 -B tests/admin_browser.py both with QA_STAGE=workspace and without that variable. For tests/visit_browser.py set QA_OPENSSL to the working Git OpenSSL executable and run one QA_JOURNEY at a time. Use matrix with QA_STAGE=media for the media limit test and clear QA_STAGE for the other journeys. These harnesses provision temporary data. The local archive storage/app/admin-qa/final-ui/screenshots.zip contains 81 PNGs and is outside Git tracking.

### Finance investigation

The synthetic two-seller COD test reproduced null commission_minor and hold_days when no applicable rule covered a sale. SellerFinance checks active rules, effective dates, seller and category. A single uncovered line leaves both group terms unknown. Existing tests verify priority, a disabled rule falling back to another rule, unchanged prior entries and balance withholding. This explains one reproducible cause. It cannot establish which historical agreements applied. Obtain approved terms and reconcile affected balances before payment.

The same fixture had zero invoice versions after placement. A confirmed order's first authorized summary request created a summary. The selected seller's first document request created its own invoice. Repeated requests reused the version and a separate credit brought the total to three. Unauthorized seller access was denied. InvoiceController requires placement and confirmed history. Confirm whether on-demand issuance meets the business requirement and reconcile any missing historical documents separately. No historical data was changed.

### Open checks

Reviewed docs/implementation/MANUAL_QA_CHECKLIST.md and the admin, phase 9 to 12 and phase 13 to 15 registers. This pass does not certify every manual combination. Owner visual review, physical-device and screen-reader checks, exhaustive permissions, large datasets and media boundary checks remain open. Preserve original 43/44 and supplementary 359/366. Partial IDs are 10.20, 10.21, 11.23, 11.24, 11.25 and 17.3. External 6.34 and deployment and recovery 15.12 remain open. Production integrations, monitoring, off-site recovery and release authorization require separate evidence. The 311 deferred catalogue images remain untouched.

## 1 January 2027 owner requirements | Local QA through 2 January 2027

Local verification covers eight requested changes on development at a959d77. Existing application routes and role checks remain in place.

1. Catalogue now opens on Overview with Categories, Products, Brands, Attributes, Inventory and Storefront content in that order. The shared script sorts only links already permitted by Blade.
2. My account groups Support tickets, Seller workspace, Notifications and My orders. Recent orders link to their own details. Opening the seller page does not create a business.
3. My orders shows placement, products, quantities, seller counts, statuses and totals. The existing scoped API handles search, status and newest-first pagination. Clear filters restores the list.
4. Customer order detail uses saved addresses, seller and variant lines, payment attempts, GST components and history. Existing eligibility checks control documents, tracking and adjustments. Public product images are current previews when available. No delivery method is inferred from a shipping fee.
5. Seller registration spans the hidden sidebar column and uses two fields per row on wider screens. A verified owner cannot repeat a legal business name after case and whitespace normalization. Distinct businesses remain supported. Review, rejection, suspension and permission gates remain in force. The four-order dashboard preview no longer truncates view-only staff order pages.
6. Operations now lists Customers, Orders, Sellers, Order Statuses, Shipping rules, GST rules, Support and Coupons in that order.
7. Admin order detail groups seller items, invoices, parcels, adjustments, payments, totals, addresses, status history and notes. Customer-visible messages and private notes remain separate. Gateway payment references require management access.
8. The shared Account disclosure floats above content. Use the arrow keys to move between My profile and Sign out. Escape returns focus to Account. Outside clicks close it. Sign out retains POST and CSRF protection.

The shared navigation in resources/js/admin.js previously grouped links in Blade emission order. The account summary and form occupied normal header flow. resources/views/components/admin-shell.blade.php now supplies the floating disclosure and optional breadcrumb slot. The existing admin-icon component supplies the new icons.

Customer changes cover resources/views/storefront/account/index.blade.php and orders.blade.php, resources/js/app.js, resources/css/storefront.css, app/Models/Order.php and OrderItem.php, and Api/V1/Orders/OrderController.php. The original browser renderer showed only identifiers and totals. Product media are eager loaded for previews, then underlying variant relations are removed from customer output. Payment fields are explicitly selected and staff history fields are excluded. The GST display reads the persisted exclusive amount and subtracts it from total GST to show the included portion.

Seller changes cover storefront/account/seller.blade.php, resources/js/seller-portal.js and Api/V1/Seller/SellerAccountController.php. The empty sidebar left a fixed 14rem grid track. Random slug uniqueness allowed repeated owner submissions, so registration now locks the owner during the duplicate check. The dashboard and order list used the same permission-dependent slice. They now have separate display limits. The seller portal still uses active membership, email verification, account approval, CheckPermission and canForSeller. Existing product, inventory, fulfilment and finance services retain their access checks.

AdminReviewController.php and resources/views/admin/order.blade.php reuse admin-table, parcel-summary and admin-notes. The previous single flow mixed summary, documents, cases and notes. The new layout keeps all authorized forms and uses the same recorded amounts. No route, migration, dependency or payment processing changes were required. Existing entry points include storefront.account, storefront.seller, storefront.orders, storefront.order, admin.orders, admin.orders.show, admin.profile and admin.logout.

Regression coverage was extended in tests/Feature/Api/V1/SellerAccountTest.php, ShoppingCheckoutOrdersTest.php and tests/admin_browser.py.

Read-only reconciliation of local order 7 found confirmed and paid status and one captured Razorpay test attempt for INR 5,305.14. Merchandise INR 4,497.00 less INR 0.00 discounts plus INR 75.00 shipping and INR 733.14 additional GST equals INR 5,305.14. INR 53.46 already included plus INR 733.14 gives total GST INR 786.60.

| Seller order ID | Merchandise INR | Gross ledger INR | Stock before and after |
| --- | ---: | ---: | --- |
| 10 | 499.00 | 534.40 | 13 to 12 |
| 11 | 949.00 | 1,172.92 | 14 to 13 |
| 12 | 3,049.00 | 3,597.82 | 39 to 38 |

Each confirmed group has one unit and one commit. No units remain reserved on these three rows. Current on-hand stock was 6,707 including 1,787 on the selected products. Five order commits since the clothing transfer explain the change from 6,712. Three belong to this order.

The three sale entries total INR 5,305.14. Commission and hold days are null on all three. SellerFinance treats missing terms as exceptions, so no net payable can be certified. No invoice_versions rows were present for this order. Document downloads can create versions and were deliberately excluded from the read-only check. No financial records were changed.

The final sequential SQLite PHPUnit run passed 237 tests with 4,257 assertions in 547.115 seconds. The focused 6 tests and 387 assertions overlap that total. An earlier run passed 236 of 237 while source and build assets were changing. The backup test passed alone with 13 assertions and again in the full rerun with stable inputs. The overlap is a possible cause, unconfirmed. Existing process-specific fake storage was retained. Laravel Pint, node --check for all three edited modules, Vite production build and git diff --check passed. Vite reported an optional fontaine warning. No dependencies were added. Chromium passed the isolated workspace checks at all four widths.

Chromium used isolated SQLite fixtures, a real local admin login and the storefront token returned by the local login API. The workspace run passed at 390, 768, 1024 and 1440 pixels. Each width has 10 before and 10 after PNGs under storage/app/admin-qa/jan01/before and storage/app/admin-qa/jan01/after. File suffixes are Catalogue, Operations, dashboard, orders, detail, registration, approved, admin-order, closed and account. The after fixture includes a synthetic order item for SKU checks that was absent from the original empty-line fixture.

The Account heading displacement fell from 96 px to 0 px at every width. Header bounds were stable, the floating panel fit inside the viewport, and keyboard focus, arrows, Escape and outside dismissal passed. The main page had no horizontal overflow. Wide tables retain local scrolling. The browser checked exact menu sequencing, default Catalogue expansion, active Orders highlighting, quick links, no results, reset, order details and staff controls. With 21 orders the customer saw 20 then 1, while view-only seller staff saw a four-row preview and pages of 15 then 6. Additional isolated checks covered a restricted support account, incomplete registration, duplicate rejection without losing inputs, pending verification, rejection and suspension. The last two states used fixture changes. No real seller or customer was altered.

To reproduce the main run from PowerShell, set $env:QA_STAGE='workspace' and run py -3.13 -B tests/admin_browser.py. This refreshes the after directory. The local screenshots are ignored evidence, outside the Git diff. The run did not exercise every seller editor or payment, invoice, settlement and case action in a browser. It did not use live identities, external couriers, real funds or staging.

Keep the existing acceptance totals of 43/44 and 359/366 unchanged. This local UI pass does not certify the outstanding release checks. Review missing commission and hold terms, invoice issuance and deployment prerequisites before staging sign-off. Preserve the 311 deferred images and the source workbook. The working tree includes earlier catalogue changes. Nothing was staged, committed, pushed or deployed.

## Admin listing review on 30 December 2026

Final isolated SQLite regression passed 233 tests with 4,094 assertions. The previous baseline was 233 with 4,093. The extra assertion checks the Inventory reconciliation column. The final focused run passed 14 tests with 295 assertions and overlaps the full suite. HTTPS Chromium passed 87 authenticated cases at five widths. The local screenshot index contains 989 PNG files, including comparison and intermediate states. Acceptance remains 43/44 and 359/366.

The route inventory at `5854973` on development remains 115 web routes including 61 GET patterns. The additional 38 API matches from the broad Artisan path search are excluded. The five binary GET patterns remain outside layout QA. The earlier route register below includes the individual Add and Edit paths. This matrix counts 53 distinct admin screens with records, including 49 filtered listings and four embedded record views. It counts the three storefront content types and 17 finance reports separately. Profile and sign-in are account forms. Seller groups are managed through Sellers, roles through Staff, and return and replacement cases through Orders.

The new Blade table wraps records in a labelled, keyboard-scrollable region. The shared shell supplies action icons and the admin stylesheet covers native tables, badges, feedback, dialogs and focus. Existing filters, pagination, breadcrumbs, form actions, tabs and native confirmation behavior remain in use. The ten converted listing surfaces replace seven article-based templates and the expandable seller panel layout. Inventory uses the existing offer and variant joins plus product and seller names. Its quantity, discrepancy, stock correction and export logic remain in the existing controller.

### Evidence limits

Screenshots are local in `storage/app/admin-qa/`. The initial working-tree capture is under `before`. The synthetic comparison under `baseline` uses HEAD listing templates with the working shell and assets, including a populated Inventory card. It is not a full historical build. The matching first table capture is under `after`. Use `matrix` for the HTTPS run. A five-width review covers 390, 768, 1024, 1440 and 1920 pixels. The layout column records table and screenshot review. It does not certify every action or data state. Some financial and operational fixtures are empty. Confirm on POST describes the shared form handler where an authorized change exists. N/A read means no mutation dialog on the report, N/A report means no standalone record editor and N/A fixed identifies an embedded history or detail without a listing filter. Contextual changes depend on permissions and record state.

| Module | Route | Listing design | Filter | Actions | Add/Edit | Modal | Responsive QA | Verification status |
|---|---|---|---|---|---|---|---|---|
| Dashboard and recent records | `/admin` | Embedded tables | Panel | Reports and seller balance | N/A report | N/A read | 5 widths | Layout reviewed |
| Staff activity | `/admin/activity` | Table | Panel | Inspect audit transitions | N/A report | N/A read | 5 widths | Layout reviewed |
| Seller balance | `/admin/balances/1` | Table | Panel | Statement and commission history | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Campaign drafts | `/admin/campaigns` | Converted table | Panel | Simulation and archive | Create and inline | Confirm on POST | 5 widths | Layout reviewed |
| Customers | `/admin/customers` | Converted table | Panel | Group, status, notes and history | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Customer history | `/admin/customers/2/history` | Table | Panel | Read only | N/A report | N/A read | 5 widths | Layout reviewed |
| System health | `/admin/health` | Embedded tables | N/A fixed | Inspect logs and backup information | N/A report | N/A read | 5 widths | Layout reviewed |
| Inventory | `/admin/inventory` | Converted table | Panel | Product, variant and movement history | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Marketing | `/admin/marketing` | Table | Panel | Consent and cart review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Notifications | `/admin/notices` | Table | Panel | Template and delivery review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Orders | `/admin/orders` | Table | Panel | View order and export | N/A report | N/A read | 5 widths | Layout reviewed |
| Order detail | `/admin/orders/1` | Embedded tables | N/A fixed | Payments, items, cases and changes | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Product reviews | `/admin/ratings` | Table | Panel | Moderate eligible reviews | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Sales reports | `/admin/reports` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Sellers | `/admin/sellers` | Converted table | Panel | Review and group assignment | Group and review | Confirm on POST | 5 widths | Layout reviewed |
| Settings | `/admin/settings` | Embedded tables | N/A fixed | Recent revision history | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Seller settlements | `/admin/settlements/1` | Converted table | Panel | Preview, review and statements | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Support tickets | `/admin/support` | Converted table | Panel | Conversation and assignment | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Gift voucher drafts | `/admin/vouchers` | Converted table | Panel | History and simulation | Create and inline | Confirm on POST | 5 widths | Layout reviewed |
| Product review | `/admin/products/1/review` | Embedded tables | N/A fixed | Offers, inventory and approval | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Storefront questions | `/admin/content?kind=faq` | Table | Panel | Manage FAQs | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Storefront banners | `/admin/content?kind=banner` | Table | Panel | Manage banners | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Categories | `/admin/catalogue/categories` | Table | Panel | Manage records | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Attributes | `/admin/catalogue/attributes` | Table | Panel | Manage records | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Brands | `/admin/catalogue/brands` | Table | Panel | Manage records | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Shipping rules | `/admin/checkout/shipping` | Converted table | Panel | Edit marketplace terms | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| GST rules | `/admin/checkout/tax` | Converted table | Panel | Edit and reuse where eligible | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Coupons | `/admin/checkout/coupon` | Converted table | Panel | Edit and inspect redemptions | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Storefront pages | `/admin/content` | Table | Panel | Manage pages | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Customer Fields | `/admin/customer-fields` | Table | Panel | Manage records | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Customer Groups | `/admin/customer-groups` | Table | Panel | Manage records | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Email Templates | `/admin/email-templates` | Table | Panel | Manage records | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Store locations | `/admin/locations` | Table | Panel | Edit directory entries | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Order statuses | `/admin/order-statuses` | Table | Panel | Edit display labels | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Products | `/admin/products` | Table | Panel | Edit, review, import and export | Add / Edit | Preview, import, confirm | 5 widths | Layout reviewed |
| Staff access | `/admin/staff` | Table | Panel | Edit and inspect role permissions | Add / Edit | Confirm on POST | 5 widths | Layout reviewed |
| Finance / Ledger | `/admin/finance/ledger` | Table | Panel | Export and review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Finance / Invoice Gst | `/admin/finance/invoice-gst` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Seller Gst | `/admin/finance/seller-gst` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Gst Review | `/admin/finance/gst-review` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Commissions | `/admin/finance/commissions` | Table | Panel | Export and review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Finance / Issued Invoices | `/admin/finance/issued-invoices` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Credit Notes | `/admin/finance/credit-notes` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Order Summaries | `/admin/finance/order-summaries` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Earned Commissions | `/admin/finance/earned-commissions` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Settlements | `/admin/finance/settlements` | Table | Panel | Export and review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Finance / Payouts | `/admin/finance/payouts` | Table | Panel | Export and review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Finance / Payments | `/admin/finance/payments` | Table | Panel | Export and review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Finance / Discrepancies | `/admin/finance/discrepancies` | Table | Panel | Export and review | Contextual | Confirm on POST | 5 widths | Layout reviewed |
| Finance / Transactions | `/admin/finance/transactions` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Collections | `/admin/finance/collections` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Webhooks | `/admin/finance/webhooks` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |
| Finance / Adjustments | `/admin/finance/adjustments` | Table | Panel | Export | N/A report | N/A read | 5 widths | Layout reviewed |

### Local screenshot index

The evidence folder contains 989 PNG files including overlapping and intermediate states. It is excluded from Git. The 486 matrix files include five widths for each of 87 pages, one login capture, 35 expanded filters, ten modal views and five additional offer-history views. The other captures are grouped below.

| Directory under `storage/app/admin-qa` | PNGs | Use |
|---|---:|---|
| before | 35 | Original working-tree states, including empty Inventory |
| baseline | 51 | HEAD templates with shared assets and synthetic data |
| after | 331 | Initial comparison sweep, including the populated inventory counterpart |
| matrix | 486 | Main HTTPS sweep and targeted refresh |
| original | 25 | Populated comparison using HEAD listing templates |
| examples | 25 | Long ticket subjects, page two, rule, voucher and initial campaign table |
| operations | 11 | Stock movements, marketing and voucher draft |
| finance | 20 | Populated payments, discrepancies, payouts and ledger |
| campaign | 5 | Final compact campaign controls after simulating and checking the receipt |

Compare `baseline/admin_inventory1440.png` and `after/admin_inventory1440.png` for the same offer. Use `matrix/admin-inventory.png` for two variants and `operations/movement-1440.png` for movement history. The original and examples folders use the same 12 tickets with mixed statuses and long text. The second page retained the page size of ten and oldest-first ordering. Campaign controls were subsequently collapsed into More actions. See the campaign folder for the final state.

### Changed files in this pass

This list separates the 34 touched files from the wider pre-existing working tree. The shared table component is new and untracked.

- `ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md`
- `ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md`
- `ADMIN_PANEL_USER_GUIDE.md`
- `CODEX_HANDOVER.txt`
- `DEVELOPMENT_PROGRESS.md`
- `PHASE_15_FINAL_QA_REPORT.md`
- `app/Http/Controllers/AdminInventoryController.php`
- `docs/implementation/MANUAL_QA_CHECKLIST.md`
- `resources/css/app.css`
- `resources/js/admin.js`
- `resources/views/admin/balance.blade.php`
- `resources/views/admin/campaigns.blade.php`
- `resources/views/admin/checkout.blade.php`
- `resources/views/admin/finance.blade.php`
- `resources/views/admin/health.blade.php`
- `resources/views/admin/inventory.blade.php`
- `resources/views/admin/marketing.blade.php`
- `resources/views/admin/notices.blade.php`
- `resources/views/admin/order.blade.php`
- `resources/views/admin/portal.blade.php`
- `resources/views/admin/product-review.blade.php`
- `resources/views/admin/review.blade.php`
- `resources/views/admin/settings.blade.php`
- `resources/views/admin/settlements.blade.php`
- `resources/views/admin/staff.blade.php`
- `resources/views/admin/support.blade.php`
- `resources/views/admin/taxonomy.blade.php`
- `resources/views/admin/vouchers.blade.php`
- `resources/views/components/admin-icon.blade.php`
- `resources/views/components/admin-shell.blade.php`
- `resources/views/components/admin-table.blade.php`
- `tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php`
- `tests/admin_browser.py`
- `tests/visit_browser.py`

Suggested commit message: `feat(admin): standardize record tables, inventory reconciliation and product actions`

## 30 December 2026 | Admin UI and checkout correction at 5854973

### What changed

The Products toolbar now serves the other applicable admin lists. Shared Blade slots keep authorized exports on the left and filter and creation actions on the right. The shared panel retains submitted criteria and the existing page-size options. Where no custom sort existed, the paginated queries now accept oldest or newest ordering using a fixed direction mapping. Domain-specific sorts, report aggregation, export scope and access checks remain independent. Dashboard and report controls share spacing with the lists. Cards remain for richly structured records. Transactions, audit detail, statements and approvals keep their own actions.

Settings has General, Returns and Display labels panels with one multipart form and validation-aware selection. Settings and notification editing use the header action component. The shared form logic guards unsaved edits and duplicate submissions. The navigation still uses the longest matching module path and explicit parent links. No new production API, table, payment transition or dependency was added.

The isolated manual QA base fixture returned HTTP 201 with both tax and shipping pending. It created offers and stock without the corresponding pricing rules. The immediate Review click reached step 3 in reproduction. Expiry explicitly called editAddress and reproduced the step 1 reset. A persisted pageshow also called that reset. The exact event timing on the owner's device was unavailable. No failed quote request was required for the observed estimate.

The client now keeps incomplete estimates on Delivery, names missing costs, omits payment controls and offers retry or address editing. Expiry and history restoration invalidate the displayed quote and prompt a new server quote. A retry preserves valid inputs. Request versions suppress stale replies and changed costs are shown for renewed review. Server pricing, PIN eligibility, seller GST requirements, placement locks and COD limits remain authoritative. The new tax, seller profile and paid delivery rules exist only in disposable QA data. The lightbox uses centered 24 px SVGs in 46 px buttons with equal horizontal offsets.

### Admin route coverage

Artisan listed 115 web routes under /admin, including 61 GET patterns. All 56 HTML patterns were visited. The remaining five GET patterns serve protected files. The browser covered the sign-in screen and 87 authenticated cases, expanding dynamic catalogue, checkout, content and finance routes. Each case was checked at 390, 768 and 1440 px for document overflow. The 49 cases with filters also checked collapsed and expanded states, page-size selection availability and panel toggling. The authenticated pages used synthetic staff data. Single active navigation was checked except on the account profile.

The table records observed interactions. A header association check does not establish persistence for every form. Financial reports include empty fixtures. No real transfer, payment or communication was exercised. The file column refers to the desktop capture in `storage/app/private/qa-admin-checkout/`. Selected open panels have additional `-filter-390`, `-filter-768` and `-filter-1440` captures.

| Admin path | Active link | UI surface | Chromium | Functional evidence or limit | Screenshot |
|---|---|---|---|---|---|
| /admin/login | - | Sign-in form | 3 widths | Signed in with synthetic staff | `admin-login.png` |
| /admin | Overview | Dashboard and filters | 3 widths | Dashboard metrics rendered | `admin-overview.png` |
| /admin/activity | Activity | Toolbar and filters | 3 widths | Staff activity and restricted access | `admin-activity.png` |
| /admin/balances/1 | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-balances-1.png` |
| /admin/campaigns | Marketing | Toolbar and filters | 3 widths | Toggle and size control | `admin-campaigns.png` |
| /admin/campaigns/create | Marketing | Header and form | 3 widths | Render only | `admin-campaigns-create.png` |
| /admin/customers | Customers | Toolbar and filters | 3 widths | Customer filter and restricted role check | `admin-customers.png` |
| /admin/customers/2/history | Customers | Toolbar and filters | 3 widths | Toggle and size control | `admin-customers-2-history.png` |
| /admin/health | System health | Diagnostics and cards | 3 widths | Render only | `admin-health.png` |
| /admin/inventory | Inventory | Toolbar and filters | 3 widths | Offer-specific stock link and isolation | `admin-inventory.png` |
| /admin/marketing | Marketing | Toolbar and filters | 3 widths | Toggle and size control | `admin-marketing.png` |
| /admin/notices | Notifications | Toolbar, filters and template actions | 3 widths | Toggle and size control | `admin-notices.png` |
| /admin/orders | Orders | Toolbar and filters | 3 widths | Status filter and order link | `admin-orders.png` |
| /admin/orders/1 | Orders | Detail and controls | 3 widths | Opened from list | `admin-orders-1.png` |
| /admin/profile | - | Account and password form | 3 widths | Account menu, no sidebar module | `admin-profile.png` |
| /admin/ratings | Product Reviews | Toolbar and filters | 3 widths | Filtered, approved and hid synthetic feedback. Support role denied | `admin-ratings.png` |
| /admin/reports | Sales reports | Toolbar and filters | 3 widths | Toggle and size control | `admin-reports.png` |
| /admin/sellers | Sellers | Toolbar and filters | 3 widths | Toggle and size control | `admin-sellers.png` |
| /admin/sellers/groups/create | Sellers | Header and form | 3 widths | Header button targets form | `admin-sellers-groups-create.png` |
| /admin/settings | Settings | Header and form | 3 widths | General, Returns and Display labels toggled | `admin-settings.png` |
| /admin/settlements/1 | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-settlements-1.png` |
| /admin/support | Support | Toolbar and filters | 3 widths | Toggle and size control | `admin-support.png` |
| /admin/vouchers | Finance | Toolbar and filters | 3 widths | Synthetic history and draft only | `admin-vouchers.png` |
| /admin/vouchers/create | Finance | Header and form | 3 widths | Header button targets form | `admin-vouchers-create.png` |
| /admin/products/1/review | Products | Review panels | 3 widths | Six panels, image preview and restricted role denial | `admin-products-1-review.png` |
| /admin/content?kind=faq | Storefront content | Toolbar and filters | 3 widths | Toggle and size control | `admin-content-kind-faq.png` |
| /admin/content?kind=banner | Storefront content | Toolbar and filters | 3 widths | Toggle and size control | `admin-content-kind-banner.png` |
| /admin/content/create?kind=banner | Storefront content | Header and form | 3 widths | Synthetic banner saved | `admin-content-create-kind-banner.png` |
| /admin/content/create?kind=faq | Storefront content | Header and form | 3 widths | Header button targets form | `admin-content-create-kind-faq.png` |
| /admin/catalogue/categories | Categories | Toolbar and filters | 3 widths | Toggle and size control | `admin-catalogue-categories.png` |
| /admin/catalogue/categories/create | Categories | Header and form | 3 widths | Taxonomy save checked in separate fixture | `admin-catalogue-categories-create.png` |
| /admin/catalogue/categories/1/edit | Categories | Header and form | 3 widths | Taxonomy save checked in separate fixture | `admin-catalogue-categories-1-edit.png` |
| /admin/catalogue/attributes | Attributes | Toolbar and filters | 3 widths | Toggle and size control | `admin-catalogue-attributes.png` |
| /admin/catalogue/attributes/create | Attributes | Header and form | 3 widths | Taxonomy save checked in separate fixture | `admin-catalogue-attributes-create.png` |
| /admin/catalogue/attributes/1/edit | Attributes | Header and form | 3 widths | Taxonomy save checked in separate fixture | `admin-catalogue-attributes-1-edit.png` |
| /admin/catalogue/brands | Brands | Toolbar and filters | 3 widths | Filter order and pagination | `admin-catalogue-brands.png` |
| /admin/catalogue/brands/create | Brands | Header and form | 3 widths | Taxonomy save checked in separate fixture | `admin-catalogue-brands-create.png` |
| /admin/catalogue/brands/1/edit | Brands | Header and form | 3 widths | Taxonomy save checked in separate fixture | `admin-catalogue-brands-1-edit.png` |
| /admin/checkout/shipping | Shipping rules | Toolbar and filters | 3 widths | Toggle and size control | `admin-checkout-shipping.png` |
| /admin/checkout/shipping/create | Shipping rules | Header and form | 3 widths | Header button targets form | `admin-checkout-shipping-create.png` |
| /admin/checkout/shipping/1/edit | Shipping rules | Header and form | 3 widths | Header button targets form | `admin-checkout-shipping-1-edit.png` |
| /admin/checkout/tax | GST rules | Toolbar and filters | 3 widths | Toggle and size control | `admin-checkout-tax.png` |
| /admin/checkout/tax/create | GST rules | Header and form | 3 widths | GST class saved for eligible offer | `admin-checkout-tax-create.png` |
| /admin/checkout/tax/3/edit | GST rules | Header and form | 3 widths | Rule fields and reuse path checked in separate fixture | `admin-checkout-tax-3-edit.png` |
| /admin/checkout/coupon | Coupons | Toolbar and filters | 3 widths | Toggle and size control | `admin-checkout-coupon.png` |
| /admin/checkout/coupon/create | Coupons | Header and form | 3 widths | Header button targets form | `admin-checkout-coupon-create.png` |
| /admin/checkout/coupon/5/edit | Coupons | Header and form | 3 widths | Header button targets form | `admin-checkout-coupon-5-edit.png` |
| /admin/content | Storefront content | Toolbar and filters | 3 widths | Toggle and size control | `admin-content.png` |
| /admin/content/create | Storefront content | Header and form | 3 widths | Header button targets form | `admin-content-create.png` |
| /admin/content/1/edit | Storefront content | Header and form | 3 widths | Header button targets form | `admin-content-1-edit.png` |
| /admin/customer-fields | Customers | Toolbar and filters | 3 widths | Toggle and size control | `admin-customer-fields.png` |
| /admin/customer-fields/create | Customers | Header and form | 3 widths | Header button targets form | `admin-customer-fields-create.png` |
| /admin/customer-fields/1/edit | Customers | Header and form | 3 widths | Header button targets form | `admin-customer-fields-1-edit.png` |
| /admin/customer-groups | Customers | Toolbar and filters | 3 widths | Toggle and size control | `admin-customer-groups.png` |
| /admin/customer-groups/create | Customers | Header and form | 3 widths | Header button targets form | `admin-customer-groups-create.png` |
| /admin/customer-groups/1/edit | Customers | Header and form | 3 widths | Header button targets form | `admin-customer-groups-1-edit.png` |
| /admin/email-templates | Email Templates | Toolbar and filters | 3 widths | Toggle and size control | `admin-email-templates.png` |
| /admin/email-templates/create | Email Templates | Header and form | 3 widths | Header button targets form | `admin-email-templates-create.png` |
| /admin/email-templates/order_confirmation/edit | Email Templates | Header and form | 3 widths | Header button targets form | `admin-email-templates-order_confirmation-edit.png` |
| /admin/locations | Settings | Toolbar and filters | 3 widths | Toggle and size control | `admin-locations.png` |
| /admin/locations/create | Settings | Header and form | 3 widths | Header button targets form | `admin-locations-create.png` |
| /admin/locations/1/edit | Settings | Header and form | 3 widths | Header button targets form | `admin-locations-1-edit.png` |
| /admin/order-statuses | Order Statuses | Toolbar and filters | 3 widths | Toggle and size control | `admin-order-statuses.png` |
| /admin/order-statuses/create | Order Statuses | Header and form | 3 widths | Header button targets form | `admin-order-statuses-create.png` |
| /admin/order-statuses/confirmed/edit | Order Statuses | Header and form | 3 widths | Header button targets form | `admin-order-statuses-confirmed-edit.png` |
| /admin/products | Products | Toolbar and filters | 3 widths | Import validation, metadata submission and desktop toolbar | `admin-products.png` |
| /admin/products/create | Products | Header and form | 3 widths | Header button targets form | `admin-products-create.png` |
| /admin/products/1/edit | Products | Header and form | 3 widths | Five saved images, primary and caption after reload | `admin-products-1-edit.png` |
| /admin/staff | Staff access | Toolbar and filters | 3 widths | Toggle and size control | `admin-staff.png` |
| /admin/staff/create | Staff access | Header and form | 3 widths | Header button targets form | `admin-staff-create.png` |
| /admin/staff/4/edit | Staff access | Header and form | 3 widths | Synthetic agent role change and audit | `admin-staff-4-edit.png` |
| /admin/finance/ledger | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-ledger.png` |
| /admin/finance/invoice-gst | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-invoice-gst.png` |
| /admin/finance/seller-gst | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-seller-gst.png` |
| /admin/finance/gst-review | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-gst-review.png` |
| /admin/finance/commissions | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-commissions.png` |
| /admin/finance/issued-invoices | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-issued-invoices.png` |
| /admin/finance/credit-notes | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-credit-notes.png` |
| /admin/finance/order-summaries | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-order-summaries.png` |
| /admin/finance/earned-commissions | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-earned-commissions.png` |
| /admin/finance/settlements | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-settlements.png` |
| /admin/finance/payouts | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-payouts.png` |
| /admin/finance/payments | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-payments.png` |
| /admin/finance/discrepancies | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-discrepancies.png` |
| /admin/finance/transactions | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-transactions.png` |
| /admin/finance/collections | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-collections.png` |
| /admin/finance/webhooks | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-webhooks.png` |
| /admin/finance/adjustments | Finance | Toolbar and filters | 3 widths | Toggle and size control | `admin-finance-adjustments.png` |

### Protected GET responses

These routes are file responses, so the page layout and filter checks do not apply. The browser verified product preview bytes. The remaining downloads were inventoried without a separate browser check in this sweep.

- `/admin/balances/{seller}/statement`
- `/admin/cases/{adjustment}/evidence`
- `/admin/products/{product}/images/{image}`
- `/admin/sellers/{sellerAccount}/profiles/{profile}/{field}`
- `/admin/settlements/{seller}/{batch}/statement`

### Action inventory

These existing handler routes have no separate management page. They retain their server-side permissions and business validation. Inclusion records route discovery only. The page table and QA report identify exercised operations.

| Method | Path | Handler route name |
|---|---|---|
| POST | `/admin/balances/{seller}/commission` | `admin.commission` |
| POST | `/admin/campaigns/deliveries/{delivery}/reconcile` | `admin.campaigns.reconcile` |
| POST | `/admin/campaigns/{campaign?}` | `admin.campaigns.save` |
| POST | `/admin/cancellations/{group}` | `admin.cancellation` |
| POST | `/admin/cases/{adjustment}` | `admin.case.decide` |
| POST | `/admin/catalogue/{section}/{record?}` | `admin.taxonomy.save` |
| POST | `/admin/categories/{category}/feature` | `admin.category.feature` |
| POST | `/admin/categories/{category}/mapping` | `admin.taxonomy.map` |
| POST | `/admin/checkout/{type}` | `admin.checkout.save` |
| POST | `/admin/content/{content?}` | `admin.content.save` |
| POST | `/admin/customer-fields/{field?}` | `admin.fields.save` |
| POST | `/admin/customer-groups/{group?}` | `admin.groups.save` |
| PATCH | `/admin/customers/{customer}` | `admin.customers.update` |
| PATCH | `/admin/customers/{customer}/membership` | `admin.groups.assign` |
| POST | `/admin/finance/commissions` | `admin.finance.rule` |
| POST | `/admin/finance/commissions/{rule}` | `admin.finance.toggle` |
| POST | `/admin/finance/ledger` | `admin.finance.adjust` |
| POST | `/admin/finance/payments/{intent}/review` | `admin.finance.review` |
| POST | `/admin/finance/payouts/{payout}` | `admin.finance.payout` |
| POST | `/admin/inventory/{offer}` | `admin.inventory.adjust` |
| POST | `/admin/locations/{location?}` | `admin.locations.save` |
| POST | `/admin/login` | `admin.authenticate` |
| POST | `/admin/logout` | `admin.logout` |
| POST | `/admin/marketing/{customer}/suppression` | `admin.marketing.suppression` |
| POST | `/admin/notes/{subject}/{record}` | `admin.notes` |
| POST | `/admin/notices` | `admin.notices.save` |
| POST | `/admin/notices/{delivery}/retry` | `admin.notices.retry` |
| POST | `/admin/notices/{version}/preview` | `admin.notices.preview` |
| POST | `/admin/offers/{offer}` | `admin.offer.review` |
| POST | `/admin/order-statuses/{code?}` | `admin.statuses.save` |
| POST | `/admin/orders/{group}/shipments/{parcel}/tracking` | `admin.orders.tracking` |
| POST | `/admin/orders/{order}/customer-notes` | `admin.orders.publish` |
| POST | `/admin/orders/{order}/document` | `admin.document` |
| POST | `/admin/password` | `admin.password` |
| POST | `/admin/products` | `admin.product.store` |
| POST | `/admin/products/bulk-review` | `admin.product.bulk` |
| POST | `/admin/products/import-metadata` | `admin.product.import` |
| POST | `/admin/products/{product}` | `admin.product.update` |
| POST | `/admin/products/{product}/feature` | `admin.product.feature` |
| POST | `/admin/products/{product}/metadata` | `admin.product.metadata` |
| POST | `/admin/products/{product}/review` | `admin.product.review` |
| POST | `/admin/ratings/{review}` | `admin.rating.review` |
| POST | `/admin/replacements/{replacement}/approve` | `admin.replacements.approve` |
| POST | `/admin/seller-groups/{seller?}` | `admin.seller.group` |
| POST | `/admin/sellers/{seller}/review` | `admin.seller.review` |
| POST | `/admin/settings` | `admin.settings.save` |
| POST | `/admin/settlements/{seller}` | `admin.settlements.prepare` |
| POST | `/admin/settlements/{seller}/{batch}` | `admin.settlements.decide` |
| POST | `/admin/staff/{account?}` | `admin.staff.save` |
| POST | `/admin/support/{ticket}` | `admin.support.review` |
| POST | `/admin/voucher-entries/{entry}/restore` | `admin.vouchers.restore` |
| POST | `/admin/vouchers/{voucher?}` | `admin.vouchers.save` |
| POST | `/admin/vouchers/{voucher}/preview` | `admin.vouchers.preview` |
| POST | `/admin/vouchers/{voucher}/{decision}` | `admin.vouchers.decide` |

### Changed files relative to 5854973

52 unstaged paths at handover. Synthetic screenshots are private local evidence.

- `ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md`
- `ADMIN_MANAGEMENT_FEATURE_AUDIT.md`
- `ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md`
- `ADMIN_PANEL_USER_GUIDE.md`
- `CODEX_HANDOVER.txt`
- `DEVELOPMENT_PROGRESS.md`
- `PHASE_13_TO_15_ACCEPTANCE_CHECKLIST.md`
- `PHASE_15_FINAL_QA_REPORT.md`
- `PHASE_9_TO_12_ACCEPTANCE_CHECKLIST.md`
- `app/Http/Controllers/AdminCheckoutController.php`
- `app/Http/Controllers/AdminFinanceController.php`
- `app/Http/Controllers/AdminInventoryController.php`
- `app/Http/Controllers/AdminNoticeController.php`
- `app/Http/Controllers/AdminPortalController.php`
- `app/Http/Controllers/AdminReviewController.php`
- `app/Http/Controllers/AdminVoucherController.php`
- `app/Http/Controllers/SupportTicketController.php`
- `app/Support/AdminPagination.php`
- `docs/implementation/MANUAL_QA_CHECKLIST.md`
- `resources/css/app.css`
- `resources/css/storefront.css`
- `resources/js/admin.js`
- `resources/js/checkout.js`
- `resources/views/admin/balance.blade.php`
- `resources/views/admin/campaigns.blade.php`
- `resources/views/admin/checkout.blade.php`
- `resources/views/admin/content.blade.php`
- `resources/views/admin/customer-fields.blade.php`
- `resources/views/admin/customer-groups.blade.php`
- `resources/views/admin/email-templates.blade.php`
- `resources/views/admin/finance.blade.php`
- `resources/views/admin/inventory.blade.php`
- `resources/views/admin/locations.blade.php`
- `resources/views/admin/marketing.blade.php`
- `resources/views/admin/notices.blade.php`
- `resources/views/admin/portal.blade.php`
- `resources/views/admin/ratings.blade.php`
- `resources/views/admin/reports.blade.php`
- `resources/views/admin/review.blade.php`
- `resources/views/admin/settings.blade.php`
- `resources/views/admin/settlements.blade.php`
- `resources/views/admin/staff.blade.php`
- `resources/views/admin/statuses.blade.php`
- `resources/views/admin/support.blade.php`
- `resources/views/admin/taxonomy.blade.php`
- `resources/views/admin/vouchers.blade.php`
- `resources/views/components/admin-filters.blade.php`
- `resources/views/components/admin-size.blade.php`
- `resources/views/storefront/catalog/show.blade.php`
- `tests/Feature/AdminPortalTest.php`
- `tests/admin_browser.py`
- `tests/visit_browser.py`

## 30 December 2026 | Admin navigation, forms and catalogue

Recovered clean development at 130b405. The previous local report referenced b9ea909. The shared admin shell retains the role and permission gates. The sidebar resolves the longest matching admin path, maps secondary routes to the parent module and uses grouped native disclosures. The small-screen menu uses a modal drawer. Shared dialog handlers coordinate outside clicks, Escape, dismissal guards and form reset. Native modal focus handling and the existing confirmation step remain in use.

Products uses shared filter controls, icons and badges. Metadata import and catalogue exports keep their original server operations. The existing ratings query adds an integer star filter and whitelisted date and rating orderings. The new GET /admin/products/{product}/review uses products.view in the existing operations and super-admin group. The original POST routes still authorize individual decisions. Review and inventory links use the dedicated page. Stock remains conditional on inventory access. The seller decision partial is shared. No schema change or new approval transition.

Management pages use an external form-associated header button. Separate draft, mapping, moderation, placement and other independent actions keep their own meanings. The storefront uses the ordered public images, synchronizes the main image and modal thumbnails, and uses native dialog focus and dismissal behavior. No changes to checkout, inventory writes, fulfilment or payments.

See PHASE_15_FINAL_QA_REPORT.md for evidence. Owner review and Git writes remain pending. Eight Composer advisory reviews, production upload settings, indexing, provider credentials and live production verification remain separate.

### Changed files at handover

- `ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md`
- `ADMIN_MANAGEMENT_FEATURE_AUDIT.md`
- `ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md`
- `ADMIN_PANEL_USER_GUIDE.md`
- `CODEX_HANDOVER.txt`
- `DEVELOPMENT_PROGRESS.md`
- `PHASE_13_TO_15_ACCEPTANCE_CHECKLIST.md`
- `PHASE_15_FINAL_QA_REPORT.md`
- `app/Http/Controllers/AdminReviewController.php`
- `docs/implementation/MANUAL_QA_CHECKLIST.md`
- `resources/css/app.css`
- `resources/css/storefront.css`
- `resources/js/admin.js`
- `resources/js/app.js`
- `resources/js/dialogs.js`
- `resources/views/admin/campaigns.blade.php`
- `resources/views/admin/checkout.blade.php`
- `resources/views/admin/content-form.blade.php`
- `resources/views/admin/customer-field-form.blade.php`
- `resources/views/admin/customer-group-form.blade.php`
- `resources/views/admin/email-editor.blade.php`
- `resources/views/admin/inventory.blade.php`
- `resources/views/admin/location-form.blade.php`
- `resources/views/admin/notice-form.blade.php`
- `resources/views/admin/product-form.blade.php`
- `resources/views/admin/product-review.blade.php`
- `resources/views/admin/ratings.blade.php`
- `resources/views/admin/review-decision.blade.php`
- `resources/views/admin/review.blade.php`
- `resources/views/admin/seller-group-form.blade.php`
- `resources/views/admin/staff-form.blade.php`
- `resources/views/admin/status-form.blade.php`
- `resources/views/admin/taxonomy-form.blade.php`
- `resources/views/admin/voucher-form.blade.php`
- `resources/views/components/admin-badge.blade.php`
- `resources/views/components/admin-filters.blade.php`
- `resources/views/components/admin-form-actions.blade.php`
- `resources/views/components/admin-icon.blade.php`
- `resources/views/components/admin-placement.blade.php`
- `resources/views/components/admin-shell.blade.php`
- `resources/views/storefront/catalog/show.blade.php`
- `resources/views/storefront/partials/modal.blade.php`
- `routes/web.php`
- `tests/Feature/AdminPortalTest.php`
- `tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php`
- `tests/admin_browser.py`
- `tests/visit_browser.py`

## 29 December 2026 | Second acceptance corrections

Base development b9ea909. The earlier 39-file catalogue correction is committed. This follow-up reuses the existing schema. No migration, migration rollback or MySQL restore was run.

### Upload diagnosis and operating limits

The temporary HTTPS proxy forwarded the multipart request and content length to the built-in PHP server. The original 5,337,345-byte request reached cli-server. Its first three files arrived as 102,873, 102,872 and 102,850 bytes. PHP reported error codes 0, 0, 0 and 1. The rejected fourth image had zero received bytes. The server allowed 2 MiB per file and 8 MiB per request, max_file_uploads was 20, and temporary storage was writable. The request was below 8 MiB. UPLOAD_ERR_INI_SIZE caused the photos.3 failure before Laravel could validate or persist the fourth file. The previously saved image remained.

For QA only, the server command uses upload_max_filesize=6M, post_max_size=64M and max_file_uploads=20. The application still caps each file at 5 MiB. The extra transport headroom allows application feedback. Four PNG files of 5,026,778, 5,026,568, 5,026,533 and 5,026,797 bytes arrived with four zero codes in a 20,109,425-byte request. After reopening, five saved images were present. These are synthetic high-entropy fixtures to exercise the encoder.

Before allowing larger uploads outside QA, obtain owner approval for the same PHP limits in the serving SAPI, ensure the HTTP body limit is at least 64 MiB, check writable temporary storage and restart the relevant worker. Verify the active SAPI again. No machine setting, public link or development storage was changed. Requests rejected upstream cannot preserve form fields. The browser estimates the total size before submitting. The server validates received counts, ownership, MIME, dimensions and final gallery count. Failed transactions clean new files and old files are retired after commit. The saved filename is the generated storage basename.

### Ordering and discovery

Order tables use permission-protected detail routes. Order metadata is read-only. Existing shipment, notes, cancellation, adjustment, replacement and document controls retain their checks. Seller groups and payment states stay distinct from parent order labels.

StorefrontSeo normalises the canonical and sitemap origin using STOREFRONT_PUBLIC_URL, defaulting to APP_URL. Configure a trusted HTTPS origin without a path. Existing homepage, category, brand, product and CMS fields supply metadata. The catalogue keeps paginated canonicals. Additional filters are excluded from indexing. Approved product slug changes saved in the admin editor can redirect via the audit history to a currently eligible product. Older slugs without history cannot be inferred. CMS page keys remain fixed. Product schema uses eligible seller offers and published ratings. The first saved image appears first. Gallery dimensions, lazy thumbnails and WebP encoding limit layout changes and transfer size.

### Release gates

Keep STOREFRONT_INDEXING_APPROVED=false. Local, QA and staging disallow crawling. Production also requires explicit approval and production environment configuration before enabling the switch. Route robots.txt through Laravel and clear any prior cached static copy. Retain authentication and private storage independently of crawler directives. After approval verify the final origin, redirects, canonical tags, offer prices and availability with URL Inspection and Rich Results Test. Verify ownership in Search Console, submit /sitemap.xml and monitor indexing and merchant reports. Optionally prepare a Merchant Center feed from approved identifiers, images, prices and stock after reviewing shipping and return policies. No registration or submission was performed. Search position is not guaranteed.

References include [Google pagination guidance](https://developers.google.com/search/docs/specialty/ecommerce/pagination-and-incremental-page-loading), [product snippets](https://developers.google.com/search/docs/appearance/structured-data/product-snippet) and [robots directives](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag).

### Transactional email

The existing OrderNotices delivery rows and after-commit jobs continue to handle consent, verified accounts, retries and review of uncertain email outcomes. Customer confirmation uses confirmed-{order ID}. Seller confirmation uses new-{seller order ID}. The delivery key includes user and channel. The first verified active owner of an approved seller is selected for email. Issuance uses separate customer and seller event keys based on the actual document number. Guest addresses and accounts without email consent are outside this account-based sending workflow.

Confirmation emails contain the server's saved prices, quantities, seller references and applicable totals. COD confirmation preserves pending payment wording. Seller messages are restricted to that group. The worker rechecks ownership. Documents are created by the existing authorised accounting workflow, never by template previews. IssuedInvoice validates the encrypted version, order, group, number and type, then renders a private PDF on demand. Issuance emails can attach the scoped PDF. Summary and credit note downloads do not produce invoice emails. Templates and seller presets are versioned in notice_templates. Drafts and attachment settings are isolated from active event topics. The seller editor allows platform-approved headings only. The provider, production queue workers and sender identity remain subject to separate approval.

## 28 December 2026 | Catalogue and order administration

Base eeddb8b on development. Product routes use the existing admin role gate, view and approval permissions and the relevant create or update permission. AdminCatalogueController saves the catalogue record and ordered product media in a transaction. CatalogueSubmission and CatalogueImage share seller rules and WebP encoding. New products start with one variant. No offer, seller ownership, reservation or ledger entry is created. Review controls remain in a dialog. Inventory stays behind its existing permission check.

The admin filter component wraps product, seller, order, customer, taxonomy, inventory, voucher, report and order label filters. The query forms and export endpoints retain their original responsibilities.

AdminOrderStatusController stores display overrides in versioned marketplace_preferences and records staff actions in marketplace_audits. The parent order codes are pending_payment, confirmed, delivered, partially_delivered and cancelled. Payment, seller shipment, return, refund and replacement workflows are separate. A new executable state needs owner decisions on transition authority, side effects and reporting. No schema change or MySQL restore required.

Category and brand links use same-origin public disk paths. With no public/storage mapping, the default local disk signed route can receive storage requests and return 403. A constrained route now checks records, visibility, MIME and disk contents before streaming. Public product files require approved products through this route. Direct static hosting can bypass application checks and needs separate server review. No development link was created or replaced.

Original 43/44 and supplementary 359/366 remain unchanged. No new owner sign-off.

## 28 December 2026 | Customer storefront implementation

The development branch still points at 8e7632c. The prior admin and checkout batch remains in the working tree. The reference PNGs were absent from Windows TEMP. The storefront uses the approved navy and orange palette and original local vector art alongside the existing identity and configured content.

| Customer surface | Work delivered |
| --- | --- |
| Home, header, department menu and footer | Shared search, account, wishlist and cart actions, active root and child links, keyboard controls, responsive navigation, configured hero copy, category photos with fallbacks, product collections and promotions. |
| Products, category and brand slug pages, search | Shared breadcrumbs, count, native filter disclosure, supported sorting and price filters, grid/list controls, query-preserving pagination and empty state. |
| Product detail | Main image and thumbnails, offer selector, price and inventory status, quantity, seller information, description, available variant attributes, reviews and related products. Product cards support quick add for a single available offer and direct shoppers to detail for choices. |
| Wishlist and lists | Product imagery, saved items, comparison, recent views and removal controls. Existing customer and session rules apply. |
| Cart | Seller groups, variant, quantity, removal, availability, line and merchandise totals. The optional storefront presentation on cart and wishlist reads supplies display fields without changing default requests. The checkout quote controls payable amounts. |
| Checkout and confirmation | Shared styling for Address, Delivery, Review order and Payment, billing, shipments, GST, coupon, eligibility and confirmation. Existing quote and order code remains authoritative. |
| Login, registration, forgot/reset password, email and OTP verification | Shared form cards, controls, labels, focus and validation styles. |
| Account dashboard, profile, security, addresses, create and edit | Responsive navigation, forms and cards. |
| Orders, order detail, cancellations, guest and signed tracking, notifications and support | Shared layout, status, cards and responsive content. Returns, replacements, refunds and documents retain their existing order workflows. No standalone voucher or credit-note management page was introduced. |
| Locations, published pages and FAQ | Shared typography, layout, navigation and footer. |

Reusable pieces include resources/css/storefront.css, header and footer partials, the hero illustration, product-card Blade partial and shared shopping image renderer. Print invoices retain their document layout. Seller, moderation, audit, checkout rule administration and finance screens retain their existing workflows. No schema or dependency changes were needed.

See PHASE_15_FINAL_QA_REPORT.md for evidence and docs/implementation/MANUAL_QA_CHECKLIST.md for the owner walkthrough.

## 28 December 2026 | Local integration verified

Initial state was development at 8e7632c with four existing modifications in CODEX_HANDOVER.txt, docs/implementation/MANUAL_QA_CHECKLIST.md and both browser harnesses. The earlier launcher changes remain in place. No Git writes, migrations against development, dependency changes, workbook edits or deployment.

Final full regression passed 227 tests and 3,911 assertions. See PHASE_15_FINAL_QA_REPORT.md for browser, financial and inventory evidence. The shared empty state distinguishes filtered searches from unconfigured lists.

### Module checklist

| Class | Module | Work and remaining checks |
| --- | --- | --- |
| A | Categories | Dedicated list, create and edit. Parent selector, mapping and placement retained. Large parent selectors still need usability review. |
| A | Brands | Dedicated list, create and edit with image and search metadata. |
| A | Attributes and allowed choices | Dedicated list, create and edit with group and type filters. |
| A | Pages, FAQ, banners | Separate forms and title search. Legacy edit query still works. |
| A | Customer groups | Dedicated list, create and edit. Assignment stays with customers. |
| A | Customer fields | Dedicated list, create and edit. Existing choices stay immutable. |
| A | Store locations | Separate add and edit pages. Existing seller and status filters remain. |
| A | Staff access | Dedicated add and access change pages. Role permissions remain read-only. Self and mixed-role editing blocked. |
| E | Shipping rules, GST rules, coupons | Dedicated form routes and compatibility with edit and tax class copy queries. Existing scope, password and revision checks remain. |
| B | Campaigns, gift voucher drafts | Separate creation pages. Delivery, approval, history and recovery remain specialized. No live issuance. |
| B | Products, variants, offers, options and reviews | Product approval, metadata, placement and rating moderation retained. Page sizing changed. No independent admin variant CRUD discovered. |
| B | Customers and seller approvals | Existing review, history, assignment and access actions retained. Seller group creation has a separate page. Membership stays on the seller record. |
| B | Orders, returns, replacements, refunds, credit notes, payments | Existing review, evidence, documents and transitions retained. No generic record editing. |
| B | Inventory, support | Stock movements and conversations retain scoped histories. |
| B | Commissions, balances, settlements, payouts | Existing reconciliation and approval workflows. Secondary seller chooser remains bounded. |
| E | Marketing, consent, notification templates and deliveries | Existing filters and version workflows retained. Template editor and simulation actions still specialized. |
| C | Sales reports, finance reports, ledgers, activity, customer history | Pagination changes with existing filters and exports. |
| D | Overview, profile, settings, health | Shared navigation only. Existing singleton settings cover directory values, units, display labels and return reasons. No separate master data CRUD added. |

### Shared controls and exceptions

Primary admin lists use ten rows by default. The size selector offers 10, 25, 50 and 100. Unsupported sizes fall back to ten. Staff, customer groups, customer fields, locations and storefront content support deterministic alphabetical, newest and oldest ordering as well as their previous default order. Catalogue retains its own sort and state controls. The new reset links on support, inventory, reviews, customer and activity lists, campaign simulations, notices, vouchers and marketing clear query filters. The public API pagination contract is unchanged.

The shared shell retains the error summary when an input is ambiguous. JavaScript associates errors with unique form controls for keyboard and screen-reader users. Each CRUD module uses the same form for Add and Edit where both operations are supported. Unavailable actions are omitted. Category parents are streamed from the database, but large trees still produce long selector lists. A future search-as-you-type selector would improve usability for very large catalogues.

Notification settings are versioned by topic and channel. The editor retains its preview, active revision check, version history and test-only workflow. It does not overwrite historical versions. Product metadata import, seller membership, template versioning, payment approvals and ledger histories remain specialized. Secondary seller balances use bounded simple pagination. Out-of-range numbered lists provide a last-page recovery link.

### Checkout integration

The client uses the current checkout quote and placement endpoints. Delivery groups use server seller references internally. The UI shows seller names, charges, items, tax and discount totals. Pending shipping is labelled pending. Missing or unmatched destination rules produce rules_pending in CheckoutPricing and block CheckoutPlacement. An invalid coupon returned 422 in the fixture. No evidence identifies the exact request behind the owner's original browser failure. No rates, payment methods or server-side business policies were added. Navigating back within checkout retains inputs. Refresh starts fresh address entry unless an existing pending payment needs reconciliation. No new browser storage of addresses or payment credentials.

For manual review, test keyboard navigation through the notification preview, browser Back and reload, secondary transaction histories and retry after an interrupted payment using local test controls only. Automated evidence and remaining limitations are recorded in PHASE_15_FINAL_QA_REPORT.md.

﻿## 27 December 2026 | Accelerated local QA | development 91bde2a

Piyush Koshti approved A1-A7, B1-B5 and C1-C8 for isolated local development. The target for local handover is 28 December 2026 EOD. No authorization for production access, live financial activity, provider delivery or deployment.
Original 43/44 (97.73%). Supplementary 359/366 (98.09%). No new acceptance credit. Partial 10.20, 10.21, 11.23, 11.24, 11.25 and 17.3. External 6.34. Original 15.12 remains incomplete.

Final local regression passed 226 tests / 3,850 assertions. Admin Chromium also passed at 390, 768 and 1440 px. Pint and whitespace checks passed. Both supplementary registers agree on all 366 IDs. External evidence remains separate. See the 27 December QA report.

A1-A7. Finance approval requires an exact INR allocation from a synthetic marketplace funding record. A generic inbox notice carries no secret. Recovery replaces the hash of a claimed, unused instrument and records an audit entry. POST /api/v1/vouchers/{voucher}/simulate is restricted to isolated simulations. It links a locked order to an idempotent voucher debit and the remaining payment component. It never captures or changes an actual payment. Linked full restoration and cancellation preserve prior history. Ambiguous allocations remain in review. The finance page shows opening, movements, closing, expired liability, review counts and discrepancies. No live accounting export or GST posting.
B1-B5. A configurable in-memory adapter limits sender and recipient to test identities. POST /api/v1/campaign-simulation/events requires an isolated database, an authenticated request body and an existing simulated delivery receipt. Unique event keys reject replay. Temporary failures preserve opt-in. Permanent bounce and complaint events suppress marketing only. Campaign reports aggregate outcomes.
C1-C8. Shared health and preflight checks validate distinct HTTPS origins, declared ingress, retention days, operational contacts, mapping presence, active stock holds, latest movements and settlement entries. Configuration checks do not provision hosts, establish proxy trust, prune backups or send alerts. RPO 15 minutes and RTO four hours are planning targets.

## 27 December 2026 | Piyush Koshti | development 022e98b

Original 43/44 (97.73%) unchanged. Phases 13 and 14 are 10/10 and 20/20. Phase 15 is 13/14 with 15.12 incomplete. Supplementary increased from 358/366 (97.81%) to 359/366 (98.09%). Both registers agree on every ID. Six partial (10.20, 10.21, 11.23, 11.24, 11.25, 17.3), one external (6.34), zero pending or absent.

12.18 verified locally. Customer order details, seller orders, the seller portal and administrator Orders now share the replacement state. Only a shipped record with a synthetic reference and a matching committed reservation exposes the localized replacement_sent label. An approved refund cannot create it. Existing whole-line exclusion and return eligibility remain in place.
11.23 partial. Finance controls bind approved synthetic funding, show marketplace liability and cancel unused vouchers. The verified recipient can list and claim through the authenticated voucher API. One-time responses use private, no-store caching. The existing draft export stays masked. No live funding, delivery or financial redemption.
10.20, 10.21, 11.24, 11.25 partial. Unique delivery and template receipts support password-confirmed review without another send. Missing proof leaves the record quarantined. Existing consent, pinned cart, rolling limits and worker checks remain active. No production provider selected.
17.3 and 15.12 remain open. Preflight now checks worker completion, failed jobs, the application key, SameSite and the HTTPS host. See the consolidated responsibility and decision register in PHASE_13_TO_15_FINAL_REPORT.md.

Next open task is 11.23 live funding reconciliation design. Record the authoritative approved funding event, handling of unallocated funding and cancellation/reversal accounting with finance before connecting any live facility. Keep 6.34 blocked. Provider-specific evidence, returned-stock disposition for mixed remedies and named production operators remain outstanding. No live test or deployment authorized.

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

# Supplementary admin implementation

26 December 2026 · Post-Carbon verification at development c47eebd. The synthetic voucher replay test now checks that a second administrator cannot replace the delivery or change preview history. No new acceptance credit. 11.23 remains partial and 6.34 externally blocked. See PHASE_15_FINAL_QA_REPORT.md for separate test results and PHASE_13_TO_15_FINAL_REPORT.md for approvals.

The supplementary inventory counts 366 work items including engineering and verification criteria. Initial classifications were 8 verified, 9 pending, 235 partial, 113 absent and one external. This is a conservative working inventory. Several rows still use module-level evidence and need individual traceability. Do not use the totals as release approval.

Existing Blade shell, permission checks and finance dashboard were reused. Four new navigation controls passed tests/admin_browser.py on isolated Laravel SQLite with Chromium at 390, 768 and 1440 pixels. Three analytics additions need populated browser checks. Three focused tests passed 320 assertions including calendar boundaries, role denial and multi-seller checkout. JS syntax, Vite build and Pint completed. No dependency, schema, API or privilege changes in this increment. Retain the previous 155-test full run as historical evidence only.

Current counts are 12 verified, 12 pending, 232 partial, 109 absent and one external. Commercial approval blocks real voucher redemption. No voucher issuance, marketing delivery or external transaction was attempted. Next implement privacy-preserving storefront session attribution with exclusions and coverage dates. Then verify comparisons against populated fixtures. The original 44-group register remains separate. Production approval is withheld.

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

## 22 December 2026 - finance decisions and account statements

Locally verified supplementary 8.6 through 8.10 and original 14.4 through 14.6.
8.11 already counted approved settlement exports. Period statements extend that coverage.
The register confirmed 260 partial at entry. The earlier handover value of 263 was stale.
Supplementary totals are 110/366 verified, 255 partial, zero pending verification,
zero absent and one blocked (6.34). Original totals are 21/44 verified and 23 incomplete.
Phases 13, 14 and 15 are respectively 10/10, 11/20 and 0/14.

Payouts reserve eligible funds. Optional approved settlement links retain compatibility
with general balance requests. Requests, approvals and instruction previews check
linked ledger claims. Rejection releases the reservation. Displays and admin CSV
mask references. Existing authorized API clients retain their request UUIDs.
An approved request moves no money. The return fixture reserved 11295 paise,
released it on rejection and reserved it once on retry with a new key.

Capture checks compare order, currency, reference, amount and state. A 1000 paise
payment matched two refunds of 500 paise through partial and full states. A missing
transaction or unmatched refund remained visible. Finance reviewers record a reason
and reauthenticate. Resolution rechecks the finding under lock. Reviews preserve
history and never change provider records. Manual credits and debits append ledger
entries. Customer order detail distinguishes partial and full refunds.

Period CSV and Excel exports cover opening and closing earnings, sales, commission,
reversals, adjustments, approved settlements and reservations. Refunded reversals
are a subset of reversals. The 1000 paise fixture less 125 commission and 100
reserved left 775. Missing commissions withhold closing figures.
The new finance review migration ran only in disposable databases.

Financial SQLite regression passed 11 tests and 958 assertions. Isolated MySQL
8.4.13 on port 13319 (qa-mysql-58a89bd9b0a5) passed 1 test and 52 assertions.
Two SQL clients contested the remaining 775 paise. One won, leaving zero difference.
This exercised database locking. Concurrent HTTP requests were not tested.
HTTPS Chromium checked finance reports and masked CSV at 390, 768 and 1440 px,
then a credit, discrepancy review and payout rejection on desktop.
Seller statement CSV showed 885 paise after the credit and rejection. The seller
view, scoped download and customer partial refund message passed at all three
widths. Final SQLite statement checks passed 2 tests and 216 assertions.
These overlap the financial regression and must be reported separately.
Pint, Vite and Git whitespace passed. Full application regression remains outstanding.
Live merchant verification, professional review, delivery checks and production
approval remain outstanding. No real transfer, development migration or workbook edit.

Next 8.13 Finance / Exports. Verify cross-report CSV and Excel permissions, filters, masking and spreadsheet safety. Original 14.7 GST and invoices remains the next incomplete group. Reuse the verified tax and invoice work.

## 22 December 2026 - financial exports, GST and reporting

Verified locally against synthetic data. Supplementary 8.13 and 13.14 through
13.17 bring the register to 115/366 verified, 250 partial, zero pending
verification, zero absent and one externally blocked (6.34). No repeat credit
for 8.11, 8.12 or 13.13. Original 14.7 and 14.17 bring the original register
to 23/44 verified and 21 incomplete. Phases 13, 14 and 15 are 10/10, 13/20
and 0/14 respectively.

The finance screen separates earned commissions from rule definitions.
Filtered totals span pages and group settlement and payout states separately.
Payment and discrepancy totals distinguish currency and matching result.
Seller-specific payment filters exclude shared orders to avoid attributing
other sellers' amounts. Collection and refund references are masked on export.
Settlement notes stay in the application. Seller owners can export CSV or
Excel, inspect batches and reconcile ledger rows to statement claims.
CSV protects formula-like text. Excel stores values as literal inline strings.
Existing detail downloads remain available. The totals option adds footer rows.

The 26-row commission fixture reconciled 1000 less 25 in signed corrections
and 125 in commission to 850 paise. Screen and download totals agreed even
on page two. The GST fixture used the issued invoice and two partial credits.
Tax moved from 110 to 78 to 44 paise, with 22 CGST and 22 SGST remaining.
Snapshot bytes were unchanged. Missing, inconsistent or unsupported currency
records require review. No tax recalculation or rewrite of issued documents.

Two independent loopback Laravel servers used an isolated MySQL 8.4.13 fixture
on port 13319 (qa-mysql-eceea94eff51). Concurrent duplicate 100-paise requests
returned 201 and 409. Distinct requests competing for the remaining 775 also
returned 201 and 409. Two payout rows and two events reserved exactly 875,
leaving zero available. Separate SQL contention also produced one winner.
No new migration. Only disposable test databases received migrations.

Final SQLite regression passed 179 tests and 2765 assertions. The first run
caught an Excel literal SKU altered by CSV escaping. Inline text now preserves
the SKU and the existing inventory test passed unchanged. Overlapping SQLite
runs passed 4 tests / 222 assertions, 2 / 149 and 5 / 536. Do not add counts.
MySQL 8.4.13 on 13319 passed the final export fixture (qa-mysql-e7723b52eacd,
1 test / 124 assertions) and a separate GST fixture (qa-mysql-f8e791f036c3,
1 / 51). Earlier export checks (1 / 113) and the HTTP fixture setup (1 / 52)
overlap. Chromium at 390, 768 and 1440 px verified admin CSV totals, invoice
Excel, seller reconciliation Excel, statements and refund messaging.
Vite, Pint and Git whitespace passed. Full filtered totals scan matching
records in batches. Production-volume latency has not been measured.

The optional Vite font optimization dependency remains absent. No dependency,
development database, live payment, external messaging, workbook or deployment
change. GST statutory review, merchant verification, external delivery and
production signoff remain open. Retain the unverified navigation permissions
and remaining management screens in their existing register rows.

Next 13.18 Reports / Dates. Check inclusive ranges, reversed dates, empty results and retained filters across the remaining report screens, then 13.19 seller filters. Original 14.8 Shipping is the next incomplete Phase 14 group.

## 22 December 2026 - report dates and seller filters

Supplementary 13.18 and 13.19 verified locally. The two 366-item registers
agree on 117 verified, 248 partial, zero pending verification, zero absent
and one blocked (6.34). Original acceptance remains 23/44 verified, with
21 incomplete. Phase 13 is 10/10, Phase 14 is 13/20 and Phase 15 is 0/14.

ReportFilters validates dates and applies UTC midnight through the start of
the next day, excluding that next midnight. Stock uses the last update date.
The overview applies the same seller restriction to both comparison periods.
A seller filter excludes shared orders from whole-order finance reports.
Seller ledger and invoice GST retain the seller's share. Global visits are
hidden for seller comparisons. Seller report downloads require active ownership.
Finance navigation retains date and seller filters where applicable.

Five focused SQLite tests passed with 555 assertions. On 29 February 2024
the two boundary orders for the selected seller contributed 200 paise,
20 commission and 180 net. The prior day counted one order. The next midnight
and another seller's order were excluded. Invalid and reversed dates, open
bounds, empty results, CSV and Excel filters were checked.
Isolated MySQL 8.4.13 (qa-mysql-213f6076d6ef on port 13319) passed
1 overlapping test with 159 assertions. HTTPS Chromium at 390, 768 and
1440 px checked same-day filters, navigation retention, empty seller results
and a matching 875-paise CSV total. The browser fixture reads the existing
ledger date to respect append-only history.
Pint, Vite and Git whitespace passed. No full regression in this batch.
The earlier 179 tests and 2765 assertions remain the prior baseline.
No new migration, development data change, transaction with a provider,
workbook edit, deployment or shipping work. Existing external gates remain.

Next 13.20 Reports / Category filters. Verify category scope, seller and date combinations, retained pagination and matching CSV and Excel exports. Original 14.8 Shipping remains untouched.

## 22 December 2026 - Reporting and statistics

Original 14.16 Reporting locally verified. Supplementary Reports 13.1-13.12 and 13.20-13.32 add 25 verified items. The full Reports section now has 32 locally verified items. Supplementary totals are 142 verified, 223 partial, zero pending, zero absent and one external. Original totals are 24/44 verified and 20 incomplete. Phases 13, 14 and 15 stand at 10/10, 14/20 and 0/14.

AdminReportController and the Sales reports screen group order lines by day, seller order, product, category, seller, coupon, registered customer or customer group. ReportFilters resolves nested categories for sales and stock. Seller order status, UTC dates and seller selections apply before grouping. Totals count distinct orders by currency across all pages. Category and group assignments are current. Gross includes cancelled lines and excludes subsequent adjustments. Coupon results describe ordered value within the coupon seller scope.

The inventory monitor now exports movement history. The marketing and dashboard screens export aggregate email outcomes and conversion comparisons. Consecutive GET downloads remain usable. Existing adjustment reports mask refund references on export. Voucher reports cover drafts only. Inactive cart review is consent scoped. Supplementary 10.12 remains partial for simulated follow-up. External redemption 6.34 and production approvals remain gated.

SQLite AdminReportTest passed 1 test with 167 assertions. Eleven related SQLite tests passed 290 assertions. The overlapping isolated MySQL 8.4.13 run passed 1 test with 168 assertions. HTTPS Chromium passed sales and operational report journeys at 390, 768 and 1440 pixels plus a voucher draft check at 1440. Pint, Vite and Git whitespace passed. The optional fontaine package was absent. No dependency changes. Prior full regression of 179 tests and 2765 assertions was not repeated.

Next original 14.8 Shipping, starting with supplementary 14.7 System / Shipping and 6.9 Orders / Tracking. Check seller overrides, location eligibility and multi-seller checkout charges using isolated fixtures before changing fulfillment.

## 23 December 2026 - Shipping, fulfillment and tracking

**24 December recovery check.** Shipping was already complete. Both supplementary registers agree on 152 verified, 213 partial and one external. Original groups remain at 25/44. The isolated MySQL runner now supports QA_SHIPPING_ONLY=1. Fresh migrations and tracking passed on MySQL 8.4.13 (1 test, 36 assertions). In-memory SQLite passed 4 tests with 235 assertions. HTTPS Chromium passed the PIN rule, seller and admin corrections, registered and guest tracking, cross-session denial and width checks at 390, 768 and 1440 pixels. Both temporary servers stopped. These checks overlap earlier evidence.

Original 14.8 Shipping and supplementary 6.1-6.9 Orders plus 14.7 System / Shipping locally verified. The two supplementary registers agree on 152 verified, 213 partial, zero pending, zero absent and one external. Original acceptance is 25/44 verified with 19 incomplete. Phases 13, 14 and 15 stand at 10/10, 15/20 and 0/14.

The existing checkout engine applies marketplace exclusions, PIN and state checks, seller overrides and per-seller free-shipping thresholds. Existing packing and dispatch controls account for cancelled and previously assigned quantities. No database migration, repricing or changes to financial records. ParcelTracking serializes corrections, rejects stale values and duplicate carrier references within a seller order, and records history. Sellers can correct created parcels before dispatch. Authorized operations staff can also correct parcels in transit. Delivery locks tracking.

The admin order list matches seller, seller order and tracking number on the same group. A matched order shows all splits, payment attempts, address snapshots and history. Seller and admin screens support corrections. Registered and verified guest views show parcel references, units, carrier, status and recorded dates. Guest tracking links still require the original session. The admin guide describes rule precedence and correction limits.

Full in-memory SQLite regression passed 181 tests and 3035 assertions. An earlier focused run passed eight tests and 482 assertions before the final cancellation and transition checks were added. These checks overlap.
The isolated MySQL 8.4.13 tracking test passed 36 assertions on port 13319 and the temporary server was stopped. HTTPS Chromium verified a marketplace PIN rule, seller and admin corrections, registered multi-seller tracking, guest verification and cross-session denial. Admin, registered and guest views passed width checks at 390, 768 and 1440 pixels. Pint, Vite and Git whitespace passed. Vite warned that optional fontaine is unavailable.

Live courier booking, carrier status synchronization and proof of delivery remain outside local verification. Production credentials and approval are required before live checks. Voucher redemption 6.34 remains blocked. Shipping tests cover cancellation boundaries. The wider supplementary cancellation item 6.10 remains partial. No production messages, workbook changes, commit, push or deployment.

Next original 14.9 Coupons. Start with supplementary 10.1 Marketplace coupons and 10.2 Seller coupons. Verify ownership, stacking rules where applicable, eligibility, expiry and usage limits against isolated fixtures. Retain completed coupon reporting 13.12.


## 24 December 2026 - 14.9

Workbook mapping 10.1 marketplace coupons, 10.2 seller coupons, 10.4 restrictions, 10.5 validity, 10.6 limits and 10.7 audit. Existing 13.12 reporting retained. Product targeting in both editors, marketplace-only customer and active group targeting, private eligibility lists, locked redemption checks, single-code checkout guidance and API audit records. No schema changes. SQLite 7 tests/411 assertions including featured placement plus 2 tests/69 assertions including mocked discounted capture and refund after rule edit. MySQL 8.4.13 QA_COUPON_ONLY=1 concurrent last use produced one success and one rejection. Same flag for HTTPS Chromium verified marketplace targeting, seller save and checkout layout at 390/768/1440. Vite passed with optional fontaine warning. Previous consolidated baseline 181/3035. Live payments and external communications remain excluded.

Supplementary 158/366 verified, 207 partial, 0 pending, 0 absent, 1 external (6.34). Original 26/44 verified, 18 incomplete. Phase 13 10/10, Phase 14 16/20, Phase 15 0/14.

Next original 14.12 Featured collections and supplementary 5.9 Featured products.


## 24 December 2026 - 14.12

Workbook mapping 5.9 Featured products and original 14.12 Featured collections. Product priority applies within root and child category collections, with deterministic tie ordering. Admin placement status and schedule clearing added. SQLite 2 tests/22 assertions passed including authorization, schedule, stock, search and audit. QA_FEATURED_ONLY=1 HTTPS Chromium verified category and product forms, storefront at 390/768/1440 and stock removal. No schema or historical finance changes.

Supplementary 159/366 verified, 206 partial, 0 pending, 0 absent, 1 external (6.34). Original 27/44 verified, 17 incomplete. Phase 13 10/10, Phase 14 17/20, Phase 15 0/14.

Consolidated in-memory SQLite regression passed 184 tests with 3,108 assertions on 24 December. Focused runs overlap this total. Pint, Vite and git diff --check passed. Optional fontaine was unavailable. The MySQL race used a separate temporary server. No development migration, live payment, messaging, deployment or workbook change. Next original 14.15 Notifications, including 14.5 System notifications and 3.10 Navigation notifications. Keep external delivery disabled.


## 24 December 2026 - 14.15

Workbook mapping 10.18 Preview, 14.4 Email and 14.5 Notifications. Added event and outcome filtering, review guidance, subject and allowlisted formatted previews with plain fallback. SQLite 12 tests/213 assertions passed covering authorization, variables, retries, seller preferences, consent, suppression and duplicate safeguards. HTTPS Chromium QA_NOTICES_ONLY=1 passed in-memory delivery through the database worker, event history and unsubscribe at 390/768/1440. MySQL QA_OPERATIONS_ONLY=1 rejected duplicate inserts and competing campaign claims and restored the delivery state. Vite passed with optional fontaine warning. Production campaigns and provider idempotency remain unverified. No external delivery.

Supplementary 162/366 verified, 203 partial, 0 pending, 0 absent, 1 external (6.34). Original 28/44 verified, 16 incomplete. Phase 13 10/10, Phase 14 18/20, Phase 15 0/14.

Next 14.18 Settings. Align quote options with deployment and admin pauses, check protected defaults and revision history.


## 24 December 2026 - 14.18

Workbook mapping 14.1 General settings, 14.2 Store details, 14.3 Branding, 14.6 Payments, 14.8 Checkout and 14.17 Maintenance. Settings now show changed field names and actors for ten revisions and retain omitted optional values. Quotes respect checkout, COD and online pauses without enabling deployment-disabled methods. SQLite 5 tests/106 assertions passed including stale updates, denied roles, file validation, logo retention, localization and stale placement. QA_SETTINGS_ONLY=1 Chromium verified history, directory, units, pauses, public contact and maintenance notice at 390/768/1440. The isolated MySQL restore matched two preference revisions and the financial digest. No changes to financial rules or development data.

Supplementary 168/366 verified, 197 partial, 0 pending, 0 absent, 1 external (6.34). Original 29/44 verified, 15 incomplete. Phase 13 10/10, Phase 14 19/20, Phase 15 0/14.

Next 14.20 System health and backups. Verify scheduler and queue visibility, archive integrity and isolated database restoration.


## 24 December 2026 - 14.20

Workbook mappings 3.10 Notification navigation, 14.13 Health, 14.14 Queue, 14.15 Scheduler and 14.16 Backup. Added queue breakdown and age, scheduler heartbeat, empty artifact warnings, encrypted manifest readback and per-file verification. Isolated MySQL 8.4.13 restored an application-generated SQL dump to an empty QA database, checked 63 migrations, 91 table counts, keys, indexes, preference versions, delivery states and unchanged order and ledger digest. Settlement difference zero. SQLite 6 tests/81 assertions including encrypted application restore, negative access and stale heartbeat. QA_HEALTH_ONLY=1 Chromium passed admin notification navigation, queue, log redaction, heartbeat, backup warning and settings link with isolated storage at 390/768/1440. Initial browser attempt displayed local artifact metadata before explicit test storage binding. No existing backup modified. No host scheduler, live queue, external storage or production recovery approval inferred.

Supplementary 173/366 verified, 192 partial, 0 pending, 0 absent, 1 external (6.34). Original 30/44 verified, 14 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 0/14.

Consolidated in-memory SQLite regression passed 187 tests with 3,157 assertions. Focused checks overlap. Pint, Vite and Git whitespace passed. Vite warned about optional fontaine. All temporary QA processes stopped. Next 15.1 Customer journey in a separate execution. Usage unavailable, stop before Phase 15.

## 24 December 2026 - 15.1 Customer journey

Supplementary 6.10 through 6.15. Product selection and checkout now fall back to the public seller slug when a display name is missing. This prevents a null checkout item and preserves historical orders. QA_JOURNEY=customer in tests/visit_browser.py passed HTTPS Chromium with 390/768/1440 layout checks. Signed-in search, variant, wishlist, cart, shipping, INR 10 coupon, GST and INR 209.50 COD placement, invoice PDF, cancellation decline, private notes, tracking, evidence download, return approval, synthetic manual refund, credit PDF and support verified. SQLite focused 56 tests/1500 assertions including mocked Razorpay and isolation, then updated checkout test 1/6. MySQL 8.4.13 qa-mysql-8975302a4e17 one coupon redemption and one rejection. No external calls. Pint passed. Consolidated regression in progress.

Supplementary 179/366 verified, 186 partial, 0 pending, 0 absent, 1 external (6.34). Original 31/44 verified, 13 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 1/14.

Next 15.2 Seller journey.

## 24 December 2026 - 15.2 Seller journey

Supplementary 7.1 through 7.20. A valid replacement profile from a rejected seller now restores pending review inside the submission transaction. Invalid proof leaves the rejection intact and stale approval fails. No change to approved or suspended account rules. QA_JOURNEY=seller in tests/visit_browser.py verified registration, private proof, masked GST and bank details, rejection, resubmission, approval, GST profile creation, directory search, staff, linked products and orders, performance, stock adjustment, statement CSV, approval history and suspension blocking portal and storefront visibility. HTTPS Chromium used temporary SQLite and storage with 390/768/1440 layout checks. A delivered fixture yielded 1000 minor units less 125 commission. The owner requested 875 against the approved statement. Admin approval reserved 875 with zero unreserved and no transfer. Existing ownership, staff permission, fulfilment and finance failure cases passed in regression.

SQLite seller focus 7 tests/94 assertions. Consolidated SQLite after 15.1 passed 187/3158 and final after 15.2 passed 187 tests/3165 assertions. Focused checks overlap. Pint and git diff --check passed. Isolated MySQL 8.4.13 QA_LEDGER_ONLY=1 QA_HTTP_CLAIMS=1 initially hit two conflicts because the fixture assumed ledger ID 3. Linked the new statement to the actual inserted ledger row. Rerun qa-mysql-e2afa6db8e43 passed 1 test/159 assertions, duplicate and competing HTTP claims each returned 201 and 409, SQL reservation one winner, zero difference. Use py -3.13 -B with QA_OPENSSL=C:/Program Files/Git/usr/bin/openssl.exe for browser runs. No real provider, external message, development data, deployment or workbook change. Live usage unavailable, stopped after the two requested groups.

Supplementary 199/366 verified, 166 partial, 0 pending, 0 absent, 1 external (6.34). Original 32/44 verified, 12 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 2/14.

Next 15.3 Admin journey.

## 24 December 2026 - 15.3 Admin journey

Supplementary 3.6-3.9, 5.1-5.7, 5.13-5.20, 6.20, 6.24, 6.26-6.31, 6.33, 9.1-9.6 and 14.9-14.12. Customer ID filtering now applies to the scoped list and group exports alongside name, group and status. Invalid IDs and staff exclusion covered. SQLite 48 tests/1104 assertions. Chromium tests/admin_browser.py passed all three widths across dashboard, menus, product approval, metadata, customer groups and fields, support, settings, localisation, campaigns, templates and operations. QA_ADMIN_ONLY=1 tests/visit_browser.py passed customer address minimisation, taxonomy creation and deactivation, grouped choices and mapping, filtered pagination, escaped review moderation, private vouchers, staff role change, revoked session and audit filtering. Reused earlier order, return, refund, seller, inventory, coupon, report, statistics and health evidence. Synthetic journal only. Real redemption 6.34 remains blocked. MySQL 8.4.13 qa-mysql-7ccc71e1a1f6 verified 63 migrations, 91 tables, restore digest, keys, indexes, voucher and campaign contention, duplicate rejection and zero ledger difference.

Supplementary 237/366 verified, 128 partial, 0 pending, 0 absent, 1 external (6.34). Original 33/44 verified, 11 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 3/14.

Next 15.4 Multi-seller integration.

## 24 December 2026 - 15.4 Multi-seller integration

Supplementary 5.10 and 5.23. Product review links each stocked offer to its inventory history for inventory-authorized warehouse and super admin roles. Available stock excludes reservations and damage. Cart quantity controls identify sellers and use public slugs when display names are missing. Public catalogue and cart nested seller records now select only id, display_name, slug and status to exclude private contacts and reviewer notes.

QA_JOURNEY=multi in tests/visit_browser.py verified two offers on the same variant, distinct cart labels, INR 272 after coupon, shipping and GST, two seller groups and invoice controls, one redemption, independent inventory deductions, seller-only order lists, both cross-seller status denials and scoped inventory drilldown. SQLite focused 6 tests/520 assertions including mocked payment capture, invoicing, credits and mixed seller filtering. QA_SHIPPING_ONLY=1 MySQL 8.4.13 qa-mysql-6675da84fd9f passed one test/36 assertions for seller and parcel matching, stale updates and history. Final in-memory SQLite 187 tests/3189 assertions. Focused counts overlap.

Supplementary verification 16.1-16.10 uses the administrator role matrix, denied routes, validation, status, event history, filtered pagination, exports and shared order checks. 16.11-16.17 uses group assignment, custom fields, localisation and unit conversion, synthetic vouchers, template safety and consent in AdminPortalTest and the admin browser runs. 16.18-16.19 uses finance tests and QA_OPERATIONS_REPORTS=1 for conversion, inventory, refund and campaign reports. 16.20-16.26 and 16.29 use SQLite, isolated MySQL, consolidated regression, HTTPS Chromium at 390/768/1440, Pint, node --check on all four JS sources, Vite build with optional fontaine warning and git diff --check. Verification scores cover these local checks only. Later original release gates remain open.

Use py -3.13 -B with Git OpenSSL for HTTPS tests. QA processes exited. No development database migration, real redemption, transfer, external delivery, commit, deployment or master workbook edit. Live allowance unavailable. Stopped at the requested boundary.

Supplementary 266/366 verified, 99 partial, 0 pending, 0 absent, 1 external (6.34). Original 34/44 verified, 10 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 4/14.

Next 15.5 Reconciliation.

## 24 December 2026 - 15.5 Reconciliation

Supplementary 4.3-4.8, 4.10-4.13 and 8.1-8.2. Both dashboard periods and the order-date ledger now use seller-matched entries and withhold totals for missing sales, commission or required reversal amounts. Pending payment and expired groups are excluded. Net sales include shipping and tax after discounts and recorded reversals, separately from manual corrections. The recent orders table links to order search. Transactions group minor units by intent currency, type and status on screen and in exports. No historical financial changes.

Focused SQLite 12 tests/761 assertions covering capture retries, GST rounding, coupons, returns, credits, commission priority, multi-seller orders and access. Final isolated MySQL 8.4.13 qa-mysql-c848d77b1dbf LedgerReportTest 1 test/185 assertions including missing reversals, shared-order exclusions and filtered export totals. QA_LEDGER_ONLY=1 QA_HTTP_CLAIMS=1 produced one 201 and one 409 per concurrent pair at 100 and 775 paise, zero available afterwards. SQL reservation race produced one winner and zero difference. QA_FINANCE_ONLY=1 HTTPS Chromium at 390/768/1440 verified seller dates, GMV chart, recent order link, transaction CSV, commissions, settlement, payout rejection, unmatched refund, masked data, seller statements and GST. Partial reversal left INR 9.00 net, 1.13 commission and 7.87 earnings. Manual credit affected earnings only. Reused dashboard alert and role checks from the administrator journey. Pint passed. Consolidated run started. Real payments and transfers remain outside local approval.

Supplementary 278/366 verified, 87 partial, 0 pending, 0 absent, 1 external (6.34). Original 35/44 verified, 9 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 5/14.

Next 15.6 Security.

## 25 December 2026 - 15.6 Security

Supplementary 15.1-15.7. Product::CUSTOMER_COLUMNS limits catalogue list/detail, cart add/update/show and wishlist add/show. The API keeps the existing nesting and excludes creator and approver IDs, moderation notes and workflow dates. Seller and administrator queries are unchanged.

Focused in-memory SQLite passed 8 tests with 89 assertions in ProductOfferInventoryTest and the two new ShoppingCheckoutOrdersTest cases. Verified all seven product paths, owner and operations access to moderation notes, cross-seller rejection, denied self-approval, draft persistence, invalid sort rejection, quoted search and escaped product names. Pint formatted the changed PHP files.

Isolated Chromium admin_browser.py passed 390/768/1440 including HTTP 419 without CSRF and a successful confirmed review at 390. HTTPS QA_JOURNEY=multi verified customer product, wishlist and cart privacy, separate seller order views and denied both cross-seller updates. Reused unchanged isolated MySQL 8.4.13 LedgerReportTest evidence from 15.5 for finance access and export denials (1 test, 185 assertions). No new MySQL run.

Consolidated in-memory SQLite passed 189 tests with 3,260 assertions, including the 15.5 reconciliation changes and AdminPortalTest staff access matrix. This supersedes the unconfirmed 15.5 run. Focused counts overlap. Local verification only.

Supplementary 285/366 verified, 80 partial, 0 pending, 0 absent, 1 external (6.34). Original 36/44 verified, 8 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 6/14.

Next 15.7 MySQL and migrations. Not started.

## 25 December 2026 - 15.7 MySQL and migrations

Supplementary 15.8 Transactions, 15.10 Migration preservation and 15.11 Indexes. Extended tests/mysql_recovery.py. Isolated MySQL 8.4.13 qa-mysql-055dfebe3d71 upgraded a populated 43-migration baseline to 63. All filenames matched and replay preserved migration batches. The synthetic order and ledger digest survived upgrade, replay and restore. All 91 table counts matched after restore, as did index metadata, key mappings and foreign key actions.

InnoDB and enforcement checks passed. MySQL rejected an orphan seller order (1452), rolled back 512 ledger rows and 512 notice rows, and used composite range indexes for seller/date and notice status/update time. Settlement contention produced one claim with zero difference. Synthetic voucher and campaign claims rejected duplicates. No real delivery or redemption. Local database verification only.

No application or migration changes required. Reused 15.6 SQLite regression (189 tests, 3,260 assertions). Live allowance unavailable. Stopped after 15.7.

Supplementary 288/366 verified, 77 partial, 0 pending, 0 absent, 1 external (6.34). Original 37/44 verified, 7 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 7/14.

Next original 15.8 Performance. Not started.

## 25 December 2026 - 15.8 Performance and 15.9 Accessibility

Original completed 15.8, 15.9. Supplementary completed 15.12, 15.13, 16.27.

HomeController batches card relations across sections and narrows columns. Four categories with 1 and 128 synthetic products took 34 and 49 SQLite queries before, 23 and 23 after. No shared price or inventory cache. Storefront and API exclude inactive variants from price filters and break name and price ties by ID. Focused SQLite 4 tests and 54 assertions passed. Reused 15.7 MySQL range plans and 15.6 seller isolation, finance and staff role evidence. No schema changes.

The storefront skip link now targets a focusable main landmark. HTTPS Chromium QA_FEATURED_ONLY passed 390/768/1440 including keyboard focus transfer, accessible card controls, placement and removal after reservation. Reused admin menu and confirmation keyboard checks. Pint, four node syntax checks, Vite and Composer validate --strict and check-platform-reqs passed. Gzip CSS 20.40 kB and app JS 20.08 kB. Optional fontaine warning. npm audit clean. Composer reported PKSA-pfdn-kcbw-n4m7 on league/commonmark 2.10.12. Dependency approval requested.

Supplementary 291/366 verified, 74 partial, 0 pending, 0 absent, 1 external (6.34). Original 39/44 verified, 5 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 9/14.

Next 15.10 Playwright. Confirm QA_JOURNEY=multi, QA_NOTICES_ONLY and consolidated SQLite results. Keep 15.11 open for the Composer advisory.

## 25 December 2026 - 15.10 Playwright and release checks

Original completed 15.10. Supplementary completed 15.9.

New HTTPS Playwright multi-seller journey passed cart, wishlist, privacy, INR 272 synthetic checkout, separate seller lists, stock and cross-account denials. New notification journey passed consent and in-memory delivery. Reused 15.6 admin session and CSRF checks and 15.8 featured checks. The performance milestone SQLite suite passed 191 tests and 3,292 assertions before subsequent campaign changes.

15.11 remains open for the CommonMark advisory. 15.12 has local restore evidence from 15.7 and health checks from 14.20. Host scheduler, workers, protected off-site storage, deployment and recovery authorization remain outstanding. 15.13 and 15.14 require final documentation and working tree review. No deployment or Git writes.

Supplementary 292/366 verified, 73 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

In progress: saved email preview and inactive cart simulation checks. Confirm focused SQLite and QA_NOTICES_ONLY. Then finish documentation and Git preparation and continue remaining supplementary work. Original 15.11 awaits dependency approval.

## 25 December 2026 - Marketing and saved email simulations

Original completed none. Supplementary completed 10.8, 10.9, 10.10, 10.11, 10.12, 10.13, 10.23, 11.11, 11.12, 11.13, 11.14, 11.15, 11.16, 11.17.

The report, queue and worker share cart activity rules. Cart reminders use midnight on the draft creation date in application time and recheck the audience and cart before simulation. Saved email revisions across topics support a password-protected audited in-memory test. No schema change or external delivery. Guide updated.

Focused SQLite 9 tests and 186 assertions passed for campaign restrictions, inactive cart and conversion suppression, consent, retries, version history, active override and fallback, markup, variables, mock delivery, permission and non-email rejection. HTTPS QA_NOTICES_ONLY passed at 390/768/1440 including the worker, version test, simulated outcome, unsubscribe, empty audience and redacted withdrawal in Activity. Reused earlier administrator suppression and aggregate email reports. Production queue and provider idempotency remain open. Composer update authorized for league/commonmark only.

Supplementary 306/366 verified, 59 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

Verify approved CommonMark patch and rerun audits and full regression. Continue transactional event template coverage and documentation. Keep live provider requirements open.

## 25 December 2026 - Transactional templates and dependency audits

Original completed none. Supplementary completed 11.1, 11.2, 11.3, 11.4, 11.5, 11.6, 11.7, 11.8, 11.9, 11.10, 16.28.

Order confirmation, shipment including partial, delivery, cancellation, return request, return acceptance, completed refund and seller approval now allow channel-specific overrides. Packed status and payout use their existing families. Disabled overrides fall back to the existing family and then the configured default. History keeps existing event keys. No historical edits. Admin guide updated.

SQLite 18 tests and 158 assertions passed including 11 event cases, disabled fallback, channel isolation, duplicate handling, permissions and mocked notifications. HTTPS QA_NOTICES_ONLY verified all ten selectors, payout activation and preview, marketing and consent at 390/768/1440. Production integration for draft-only emails remains outstanding.

User approved targeted CommonMark update. Only league/commonmark changed in composer.lock, 2.10.12 to 2.11.5. Composer scripts disabled. Strict validation, platform requirements and Composer audit passed. npm audit clean. Await final regression for 15.11.

Supplementary 317/366 verified, 48 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

Catalogue links, extended CSV and media in progress. Focused SQLite 9 tests and 284 assertions passed. Confirm QA_JOURNEY=multi including temporary banner assets. Finish 15.11 regression, document 15.12 external gates and review 15.13 and 15.14.

## 25 December 2026 - Catalogue, inventory and banners

Original completed none. Supplementary completed 5.8, 5.11, 5.21, 5.22, 5.24, 10.3.

Inventory now links users who have product access to exact products and variants. Catalogue filters bind variant, barcode and seller offer together and carry product and variant IDs to exports. Approved-product CSV updates optionally include description, retaining legacy three-column imports and atomic ownership and status checks.

Focused SQLite 9 tests and 284 assertions passed for media validation, stock history and exports, link permissions, CSV rollback and publication windows. Corrected the isolated public fixture URL after the first banner run. Final HTTPS QA_JOURNEY=multi passed with byte-matched admin cover preview, movement history, product and variant links, catalogue export filters, CSV description on the storefront, and banner publication and navigation using 64px and 128px fixture sources at 390/768/1440. No schema changes.

Supplementary 323/366 verified, 42 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

In progress: offer GST class, region and effective window tests. Confirm tax SQLite and updated HTTPS multi journey. Complete consolidated regression and release documentation.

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


## Admin and catalogue preparation · 31 December 2026

Development HEAD a959d77. Preserved the existing image-removal fix and uncommitted work. No route, schema or dependency changes. Existing GET /admin/checkout/coupon, /admin/checkout/coupon/create and /admin/checkout/coupon/{rule}/edit, POST /admin/checkout/coupon and GET/POST /admin/settings remain in use.

The coupon table pairs scope with code, value with type, minimum with maximum discount, and total with customer limits. Validity shows the activation flag and offset dates. Filters, standard toolbar, separate forms, password confirmation, pagination and redemption history retain marketplace-only revision and audit controls. Shipping, GST and pricing rules remain unchanged.

CatalogueMedia reads the latest marketplace preference via StorefrontContent. Settings use the existing authorization, password, version and audit transaction. Product, category and brand images share browser and server checks. Seller uploads enforce ten inside the product lock and clean up rejected files. Logo, favicon, document and CSV limits remain separate. The shared sidebar orders authorized links as Overview, Catalogue, Operations, Administration, Finance.

### Files touched in this work

- app/Http/Controllers/{AdminCheckoutController,AdminSettingsController,AdminCatalogueController,AdminTaxonomyController}.php and app/Http/Controllers/Api/V1/Seller/ProductMediaController.php
- app/Support/CatalogueMedia.php and app/Console/Commands/CatalogueManifest.php
- resources/views/admin/{checkout,settings,taxonomy-form}.blade.php, resources/views/components/admin-product-images.blade.php and resources/views/storefront/account/seller.blade.php
- resources/css/app.css and resources/js/{admin,catalogue-image,seller-portal}.js
- tests/Feature/AdminPortalTest.php, tests/Feature/Api/V1/{ProductOfferInventoryTest,ShoppingCheckoutOrdersTest}.php and tests/visit_browser.py
- CODEX_HANDOVER.txt, DEVELOPMENT_PROGRESS.md, ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md, ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md, ADMIN_PANEL_USER_GUIDE.md and PHASE_15_FINAL_QA_REPORT.md

### Catalogue dry run

Read-only MySQL inspection found 100 products, five seller accounts, five orders, three payment transaction rows, two redemptions, seven reservations and 207 stock movements. Both invoice_versions and ledger_entries had zero rows. Order items connect variants to orders and downstream returns, payments and financial references. Preserve the reported INR 252.10 test purchase and all five orders.

All 100 match demo signatures including description, taxonomy, editions and offers. Seed origin does not establish that every field is untouched. Preserve these order-linked products and their complete variant families.

| Product | Ordered variant | Existing title |
| --- | --- | --- |
| 2 | 4 | Bluetooth Speaker |
| 6 | 11 | Mechanical Keyboard |
| 92 | 183 | Number Puzzle |
| 100 | 199 | Craft Set |

Keep all media on product 100 including four non-placeholder records. Also hold products 3, 42, 54, 68, 76, 82, 84, 91 and 99 for checkout or cart references. All 13 holds have null image requests. The 87 candidates retain IDs and Standard/Premium editions. The proposal adds Men's Clothing and eleven children with four fictional demo labels. Verify brand identities and tax classifications before approval.

### Package review and future import

1. Regenerate with php artisan catalogue:manifest --no-interaction. Preserve the approved copy and checksum separately before regenerating. The command replaces storage/app/catalogue-refresh/catalogue-image-manifest.json only. Request 87 product and 12 category WebPs from the non-null filenames and prompts.
2. Place 99 files in storage/app/catalogue-refresh/incoming. Put a trusted checksums.json beside incoming mapping basenames to lowercase SHA-256 digests. Run php artisan catalogue:manifest --check --no-interaction. It compares the live mapping byte for byte, checks names, counts, links, duplicates, hashes, format, dimensions and size, then exercises CatalogueImage encoding. Missing files or mapping drift block validation. No import mode exists.
3. After owner approval only, rehearse on an isolated copy. Recheck category parents, brand identities, collisions, ownership, stock references, pending checkouts, coupon targeting and tax rules. Lock and recheck each record inside a transaction. Skip an already-applied ID and checksum pair. Stop on any other drift. Use CatalogueImage and public disk UUID paths as in AdminCatalogueController and AdminTaxonomyController. Roll back new files on failure. Preserve original images and detach only confirmed demo placeholders through ProductMedia. Audit changes and reconcile IDs, orders, snapshots, payments, stock, prices, ledger and redemptions before release.

Suggested commit message — feat: standardize admin coupons and navigation, configure catalogue media and prepare read-only clothing manifest


### Local HTTP upload limits

The saved policy defaults to 5 MiB and accepts whole values through 10. The development database has no override. Laragon Apache and a temporary Laravel development server on port 8000 both loaded C:\laragon\bin\php\php-8.5.12-1-Win32-vs17-x64\php.ini. Both reported upload_max_filesize 2M, post_max_size 8M, max_file_uploads 20, memory_limit 128M, max_input_time 60 and max_execution_time 30 seconds. Both rejected a 5 MiB multipart file with UPLOAD_ERR_INI_SIZE before application validation. The temporary server and probes were removed.

With owner approval, set upload_max_filesize = 12M and post_max_size = 128M in that file. Keep max_file_uploads = 20. Restart Apache through Laragon. Stop and restart any php artisan serve process, then reload Media & Uploads and verify the effective values. Check any upstream body limit. Retest a real 5 MiB file and a ten-image batch on an isolated catalogue before claiming success.

Fileinfo and GD WebP support were present. CatalogueImage scales to at most 1800 pixels. A 4096-square RGBA buffer alone requires about 64 MiB and an 1800-square buffer another 12.4 MiB before framework, compressed data and encoder overhead. The 128 MiB memory and 30-second execution limits have not been stress-tested at ten maximum images. Profile peak memory and duration before increasing either setting. No global configuration or .env edits were made.


31 December verification — PHPUnit on isolated in-memory SQLite passed 236 tests with 4,157 assertions in the consolidated run. The additional standalone mapping test passed with 13 assertions. After final edits the focused regression passed 11 tests with 281 assertions, including seller image limits, coupon filters, settings, historical orders, dry-run package validation and gallery removal. Runs overlap and are reported separately. Authenticated Chromium passed at all five widths, including settings persistence. Pint, JavaScript syntax, Vite and Git diff checks passed. Evidence is in storage/app/catalogue-refresh/before and storage/app/catalogue-refresh/after. Acceptance remains 43/44 and 359/366. The server upload ceiling and owner-approved image import remain open.


## Approved local upload configuration · 31 December 2026

This supersedes the earlier 2M/8M server finding and pending configuration approval. The active file is C:\laragon\bin\php\php-8.5.12-1-Win32-vs17-x64\php.ini. Its byte-verified backup is C:\laragon\bin\php\php-8.5.12-1-Win32-vs17-x64\php.ini.20261231-225513.bak. Only upload_max_filesize (12M) and post_max_size (128M) changed. max_file_uploads already equalled 20. New PHP processes use these settings. Restart Apache once through Laragon for existing Apache workers. Stop and relaunch any existing php artisan serve process. With no local server running, start php artisan serve --no-interaction from the API directory.

The 128M request ceiling accommodates ten 10 MiB files plus multipart overhead. GD WebP support is present. The 128M memory limit, 60-second input timeout and 30-second execution timeout are unchanged. A 4096 by 4096 RGBA source and 1800-square output need approximately 76.4 MiB for pixel buffers before compressed data and framework overhead. Individual exact-size PNGs passed. Ten simultaneous maximum-dimension images were not stress-tested. No additional PHP change was demonstrated necessary.

Administration → Settings → Media & Uploads at http://localhost:8000/admin/settings uses the existing marketplace_preferences image_limit_mib field, revision transaction and audit history. No extra service, field, migration or admin route was added. StorefrontContentController and admin/content-form now share CatalogueMedia with products, seller galleries, categories and brands. New banners still require both images. Existing banners allow partial updates. Specialized uploads keep separate restrictions. The development catalogue and settings were not edited.


## Advanced men's catalogue · 31 December 2026

This replaces the earlier single-image and Standard/Premium mapping. No changes were applied to development data. The approved mapping and image package are outstanding.

| Measure | Count |
| --- | ---: |
| Existing / eligible / excluded products | 100 / 87 / 13 |
| Categories including Men's Clothing | 12 |
| Proposed demo brands | 4 |
| Source offers / additional proposed offers | 174 / 696 |
| Resulting eligible variants and offers | 870 |
| Product / category / total WebPs | 435 / 12 / 447 |
| Eligible / excluded / total units on hand | 5,922 / 790 / 6,712 |

The original holds remain on products 2, 3, 6, 42, 54, 68, 76, 82, 84, 91, 92, 99 and 100. Four order-linked variants are 4, 11, 183 and 199. All five orders and the four non-placeholder media references remain in place. Order items, cart and checkout links, reservations, saved products, reviews, custom media, ownership and seed signatures are checked again during planning. Existing IDs are not recycled across products. The inventory review found no discrepancies between the 200 on-hand counts and the latest stock movements.

### Mapping and owner approval

Alderquay Works, Veylan Loom, Northmere Row and Kaviro Thread are proposed demo labels. Confirm brand clearance before public use. Product descriptions, care instructions and fabric details are demonstration copy. Confirm actual garment specifications and size charts with sellers.

Each of two source offers supplies one colour at its current INR price. The proposal retains that offer, variant, inventory ID and seller SKU on M. S, L, XL and XXL receive deterministic new SKUs and offers owned by the same seller. Allocate each original quantity independently with weights 15%, 30%, 30%, 15%, 10% in S through XXL order. The largest fractional remainders receive the unallocated units, breaking ties in size order. Resulting totals are S 900, M 1,808, L 1,760, XL 876 and XXL 578. The plan conserves quantities per source offer and per product. Never add the source stock to the proposed total. Matched stock-out and stock-in movements are only rehearsed in isolated SQLite.

Approval is required for physical counts per colour and size, replacing editions with colours, different prices across colours, M retaining legacy SKUs and the resulting low-stock thresholds. Review category and offer-targeted promotions, shipping, HSN and GST with the owner. The rehearsal mirrors the original tax settings onto new offer IDs solely for testing. Existing demo tax codes do not establish apparel tax treatment.

### Image production

Use storage/app/catalogue-refresh/catalogue-image-manifest.json. SHA-256 f5f3c4cdf63520059b32018541a327fb53c33a57d54ccad14f8737141ed9c078. Each eligible product has five entries in images. The top-level product filename is the primary alias and does not add another request. Generate the front first, then supply that image as the visual reference for all subsequent views. The first colour has front, back and detail views. The second has a front and a three-quarter side view on an adult model. Confirm cut, trim, pattern, colour and material consistency visually. Each category gets one WebP. Protected rows have no image or variant requests. Do not include private data or any real merchant branding.

### Rehearsal boundary

The export command php artisan catalogue:manifest --no-interaction overwrites only the proposal. Keep a separate approved copy. Place exactly 447 original WebPs in storage/app/catalogue-refresh/incoming and a trusted filename-to-SHA-256 object in storage/app/catalogue-refresh/checksums.json. Use php artisan catalogue:manifest --check --no-interaction for a read-only comparison against current rows, inventory and package. It validates exact mapping, names, per-product gallery limits, associations, file types, dimensions, content decoding, path safety, duplicate files and checksums.

ClothingImport only permits transactional writes during isolated in-memory SQLite testing. The rehearsal uses the application image encoder and public disk conventions with a fake test disk. Duplicate receipts skip a repeated application. Failures roll back rows and remove newly staged files. There is no enabled development import command. Review and separately authorize a live adapter, stock locks, final tax mapping and backups before any real write.

### Implementation files

- app/Console/Commands/CatalogueManifest.php and app/Services/{ClothingPlan,ClothingImport}.php
- resources/views/storefront/catalog/show.blade.php, resources/js/app.js and resources/css/storefront.css
- tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php and tests/visit_browser.py

Existing gallery navigation, checkout controls and cart endpoints are reused. The storefront filters the original offer selector by size and colour and uses the selected offer ID for the cart. Imported media carry a colour slug in the managed WebP filename. Standard uploads without a colour tag stay common to the gallery. No route, schema or dependency changes.


## 1 January 2027 - Advanced clothing preparation verified

The proposal at storage/app/catalogue-refresh/catalogue-image-manifest.json matched the current ClothingPlan output byte for byte in a read-only database transaction. SHA-256 f5f3c4cdf63520059b32018541a327fb53c33a57d54ccad14f8737141ed9c078. The existing file was preserved. No development import, image generation, payment, configuration or application code changes were made during resumption.

Of 100 products, 87 are candidates and 13 remain excluded. The 174 eligible seller offers supply 870 unique proposed SKUs across two colours and five sizes per product. The proposal retains the original SKU and offer on M, with 696 additional offers. All 5,922 eligible units reconcile by offer. The other 790 remain protected. The database has 200 distinct seller SKUs and 6,712 units with zero differences against the latest movement on each inventory row. All five orders, ordered variants 4, 11, 183 and 199 and four non-demo media references remain present.

Five views per eligible product yield 435 requests. Twelve categories each require one image. Total 447 unique WebPs. No images are requested for excluded products. Real artwork and owner approval are pending.

The 1 January isolated SQLite run passed 10 tests with 216 assertions in 29.012 seconds. It covered catalogue discovery, product and seller data, filtering, cart scope, inventory rechecks and storefront pages. The prior 24-test run with 440 assertions is recorded in storage/logs/clothing-final.log. These are overlapping runs. The earlier in-memory rehearsal covered rollback, duplicate and corrupt files, stale mappings and idempotency. Prior Chromium checks at 390, 768 and 1440 px covered gallery navigation, zoom, colour and size changes, price, availability, quantity and cart selection. See storage/app/catalogue-refresh/clothing/choices-{390,768,1440}.png. Those fixture-generating tests and the full suite were not rerun on 1 January.

Independent manifest checks confirmed the role and allowed values of all ten attributes, distinct size-colour pairs, source variant and offer links, per-offer price and quantity, seller consistency, primary and display order, colour-specific variant keys, unique names and all exclusions. Laravel Pint passed. Node syntax checks passed for all six resources/js files. Vite built successfully with an optional fontaine warning. Git diff --check passed with document line-ending warnings. No staged files.

Approval remains necessary for the seller and product mapping, the shift from editions to colour-based prices, physical counts by size, SKU retention, low-stock thresholds, apparel tax classification, promotion and shipping eligibility, brand names, specifications and final artwork. The three-quarter model photograph supplies the side view. Approval must include visual consistency across views.

Preserve the reviewed manifest. Do not run the bare export command unless deliberate regeneration is requested. Once the 447 original WebPs are supplied, place them in storage/app/catalogue-refresh/incoming with a trusted filename-to-SHA-256 map at storage/app/catalogue-refresh/checksums.json. Run php artisan catalogue:manifest --check --no-interaction. Stop on mapping drift or package errors. The production image bytes, checksums, decoding, visual fidelity and complete real-package rehearsal cannot be verified yet. The rehearsal command is restricted to isolated in-memory SQLite. There is no enabled development import path. A separate approved live implementation and reconciliation plan are required before writing catalogue data.

### Working tree at preparation close

Branch development at a959d77. This inventory includes earlier owner and project edits. Only the implementation report, QA report, progress, acceptance checklist and handover were updated during the 1 January resumption.

#### Modified tracked files (41)

- ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md
- ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md
- ADMIN_PANEL_USER_GUIDE.md
- CODEX_HANDOVER.txt
- DEVELOPMENT_PROGRESS.md
- PHASE_15_FINAL_QA_REPORT.md
- app/Http/Controllers/AdminCatalogueController.php
- app/Http/Controllers/AdminCheckoutController.php
- app/Http/Controllers/AdminSettingsController.php
- app/Http/Controllers/AdminTaxonomyController.php
- app/Http/Controllers/Api/V1/Admin/ProductModerationController.php
- app/Http/Controllers/Api/V1/Catalog/CatalogController.php
- app/Http/Controllers/Api/V1/Checkout/CheckoutController.php
- app/Http/Controllers/Api/V1/Seller/ProductMediaController.php
- app/Http/Controllers/Storefront/DiscoveryController.php
- app/Http/Controllers/Storefront/HomeController.php
- app/Http/Controllers/StorefrontContentController.php
- app/Models/ProductMedia.php
- app/Services/StorefrontContent.php
- resources/css/app.css
- resources/css/storefront.css
- resources/js/admin.js
- resources/js/app.js
- resources/js/seller-portal.js
- resources/views/admin/checkout.blade.php
- resources/views/admin/content-form.blade.php
- resources/views/admin/product-review.blade.php
- resources/views/admin/review.blade.php
- resources/views/admin/settings.blade.php
- resources/views/admin/taxonomy-form.blade.php
- resources/views/components/admin-product-images.blade.php
- resources/views/components/admin-shell.blade.php
- resources/views/errors/403.blade.php
- resources/views/storefront/account/seller.blade.php
- resources/views/storefront/catalog/show.blade.php
- resources/views/storefront/components/product-card.blade.php
- tests/Feature/AdminPortalTest.php
- tests/Feature/Api/V1/ProductOfferInventoryTest.php
- tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php
- tests/admin_browser.py
- tests/visit_browser.py

#### Untracked files (7)

- app/Console/Commands/CatalogueManifest.php
- app/Services/ClothingImport.php
- app/Services/ClothingPlan.php
- app/Support/CatalogueMedia.php
- getDatabaseName()
- resources/js/catalogue-image.js
- resources/views/components/admin-product-image-card.blade.php


## 1 January 2027 - Visual pilot awaiting Piyush Koshti's approval

Veylan Loom, product 001, Harbour Cotton Round Neck T-Shirt. Five studio views and the Round Neck T-Shirts category flat lay are in storage/app/catalogue-refresh/incoming. Review midnight navy front, back and collar detail, rust front and adult model side view, and the category arrangement. The category uses ribbed folded tees as a collection illustration. Product 001 has a smooth jersey body with ribbed trim.

The master manifest SHA-256 remains f5f3c4cdf63520059b32018541a327fb53c33a57d54ccad14f8737141ed9c078. Built-in image generation used the navy front as the reference and also used the rust front for the model view. The resumable storage/app/catalogue-refresh/generation-progress.json records final prompts, reference filenames, sizes and checksums. Six files generated, zero approved. Do not regenerate approved files. Wait for explicit visual approval before the remaining 430 product and 11 category images. Keep the complete-package checksums separate from this pilot record.

The package is incomplete. No stock, tax, mapping, final artwork or import approval is implied. No development import, backup, restoration, application changes, new PHPUnit run or post-import verification took place at this checkpoint.


## Limited catalogue imported locally - 1 January 2027

Local ecommerce_marketplace now contains the approved update to products 1, 4, 5 and 7 through 28. The 250 selected variants hold 1,790 units and the remaining 75 products hold 4,922. Total inventory is unchanged at 6,712. The limited package uses 136 of 447 images. The remaining 311 are deferred.

The approved command checked local MySQL on 127.0.0.1 port 3309, revalidated the pinned package, checked source state under product locks and reconciled before commit. The audit action is limited.ed0335d689df0e2a8a771aaef19f1f74fa92a967900a1c0957c1882c9fd0f1f3. Four brands, 12 categories, 10 attributes and 110 category links were inserted. Size M retained the original 50 variants, SKUs, offers and inventory identifiers. The other sizes added 200 variants, offers, inventory rows and synthetic tax rules each. The 250 movement records transfer 1,244 units out and 1,244 in. The 25 placeholder associations were replaced by 124 product images. All 12 category images were associated. All 107 original public files remain byte-identical.


## Customer management | 2 January 2027

The Customers branch of resources/views/admin/portal.blade.php uses the shared filters, table, badges, icons and pagination. List queries omit notes and addresses. The new admin/customer.blade.php uses Product form actions and separate account controls. admin/customer-events.blade.php shares order links, adjustments and refund submission statuses with the history page.

routes/web.php and AdminPortalController add admin.customers.show and admin.customers.edit. RequireAdminSession records successful access by customer ID. User::customerAccounts excludes seller and staff identities. Membership, private notes and status still use the existing CSRF-protected handlers and audit records. The detail query batches saved locations and answers. Orders, tickets and notes paginate independently. No payment references are selected.

Contact and active answer visibility is limited to super administrators with orders.manage. Street lines stay private. Editing personal information, addresses or custom answers requires a separate permission decision and validation workflow. No customer role, password or email verification changes were introduced.
