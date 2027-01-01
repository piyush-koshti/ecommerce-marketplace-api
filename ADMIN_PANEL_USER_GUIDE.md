## 2 January 2027 | Navigation, dashboard and repeat purchases

On a desktop, use Collapse sidebar at the bottom of the navigation. Hover over an icon or focus it with Tab to read its label. Press Escape to dismiss the label. Choose Expand sidebar to show text. The preference applies to this browser when local storage is available. On smaller screens, Menu opens the drawer and Escape closes it.

On Overview, select a linked count to inspect its records. Access depends on your role and permissions. Low-stock offers includes sold-out inventory. Open returns lists each case with a link to the associated order. Customer counts exclude staff and seller accounts. Orders and their statuses follow the selected period and exclusive seller. Other cards show their own totals across all dates.

For customer support, use My orders to search by order number or product and filter by status. Clear filters restores the list. A linked image or name opens the current product. Each available line has its own quantity and Buy again action. Check the price in the bag. A changed or unavailable original offer requires a new choice on the storefront. No payment starts when an item is added.

## 1 January 2027 owner requirements | Local QA through 2 January 2027

Use the following paths to review the updated marketplace. Visibility depends on the signed-in role.

1. Catalogue now opens on Overview with Categories, Products, Brands, Attributes, Inventory and Storefront content in that order. The shared script sorts only links already permitted by Blade.
2. My account groups Support tickets, Seller workspace, Notifications and My orders. Recent orders link to their own details. Opening the seller page does not create a business.
3. My orders shows placement, products, quantities, seller counts, statuses and totals. The existing scoped API handles search, status and newest-first pagination. Clear filters restores the list.
4. Customer order detail uses saved addresses, seller and variant lines, payment attempts, GST components and history. Existing eligibility checks control documents, tracking and adjustments. Public product images are current previews when available. No delivery method is inferred from a shipping fee.
5. Seller registration spans the hidden sidebar column and uses two fields per row on wider screens. A verified owner cannot repeat a legal business name after case and whitespace normalization. Distinct businesses remain supported. Review, rejection, suspension and permission gates remain in force. The four-order dashboard preview no longer truncates view-only staff order pages.
6. Operations now lists Customers, Orders, Sellers, Order Statuses, Shipping rules, GST rules, Support and Coupons in that order.
7. Admin order detail groups seller items, invoices, parcels, adjustments, payments, totals, addresses, status history and notes. Customer-visible messages and private notes remain separate. Gateway payment references require management access.
8. The shared Account disclosure floats above content. Use the arrow keys to move between My profile and Sign out. Escape returns focus to Account. Outside clicks close it. Sign out retains POST and CSRF protection.

Use the seller invoice action only when a document is needed. The first download can create a stored version. Included GST is already in the price. Only additional GST contributes to the total above discounted merchandise and shipping. Missing commission data requires finance review.

The final sequential SQLite PHPUnit run passed 237 tests with 4,257 assertions in 547.115 seconds. The focused 6 tests and 387 assertions overlap that total. An earlier run passed 236 of 237 while source and build assets were changing. The backup test passed alone with 13 assertions and again in the full rerun with stable inputs. The overlap is a possible cause, unconfirmed. Existing process-specific fake storage was retained. Laravel Pint, node --check for all three edited modules, Vite production build and git diff --check passed. Vite reported an optional fontaine warning. No dependencies were added. Chromium passed the isolated workspace checks at all four widths.

## 30 December 2026 | Admin coverage and checkout recovery

### Working with the admin lists

The navy menu opens the current module. On a phone, open Menu first. Choosing another group closes the previous one. Use the page title and highlighted link to confirm where you are. Customer fields and groups belong to Customers, locations to Settings, campaigns to Marketing, and seller balances, statements and voucher drafts to Finance.

Use **Filter** to open the panel. Active means a filter or ordering choice is present. Change the criteria, page size and available ordering, then apply. Use Reset or Clear to return to the module defaults. An export link uses applied filters. Inventory and voucher export buttons submit their filter form. Apply changes first to compare the displayed rows with a download. Some downloads include summary rows or data from the whole matching order. Check each report's scope before using totals.

An Add or Create button is shown only where the operation exists and your role permits it. On edit pages, use the primary action beside the title. Settings groups fields under General, Returns and Display labels. The tabs share one form. Review changes across tabs, enter the current password and confirm. Notification template saving is separate from preview, retry and draft actions. Commission, settlement, payout, inventory, approval, access and password operations retain their own confirmation rules.

### Checkout support

An estimate with pending shipping or GST cannot proceed to payment. Check the offer ID and its effective GST classification, seller GST profile, destination state, delivery PIN and applicable seller or marketplace shipping rule. For paid shipping, check delivery GST too. A serviceability error may require a different address. Never set a zero charge or rate just to remove an error.

For a valid quote, select **Review order** on Delivery, check the addresses, seller groups and total, then continue to Payment. A customer can edit the address or coupon explicitly. After a timeout or connection failure, refresh the quote and compare the new costs before continuing. No available payment method can also mean the order is outside the configured amount, seller or PIN policy. The presence of a valid estimate alone does not guarantee COD.

For the isolated manual fixture, use the hardcover in Browser fixture, Gujarat and PIN 380001. A single paperback totaled INR 94.50 in this run, below the INR 100 COD minimum. Use synthetic identities only. Recreate the disposable manual fixture to pick up the new setup. Existing databases were left untouched.

## 30 December 2026 | Catalogue administration and product gallery

Open Menu on small screens. Select a navigation group to expand it and close the previous group. On a fresh page, only the group for the current module opens. Use Tab and Enter to navigate and Escape to close the drawer.

- **Catalogue > Products** opens the product list. Use Filter to adjust or clear search criteria. CSV and XLSX export the matching catalogue when your account has reporting access.
- **Import** accepts a UTF-8 CSV up to 256 KB with up to 100 approved products. Use the exact header `id,meta_title,meta_description` and unique positive IDs. Add `,description` only when replacing descriptions. Blank cells clear included fields. The batch must pass validation together. Check the file before confirming. Select the file again after a validation error.
- **Review** beside a product opens its staff review page. Check Overview, Variants and Seller Offers, Images, SEO, Merchandising, and Approval and History. Save metadata, schedules, offer changes and product decisions separately. Give a reason for any product decision other than approval. Your role and the current state determine the available actions.
- **Administration > Product Reviews** is for verified customer feedback. Filter by product ID, customer ID, stars or status. Sort by date or rating. Review the history before saving a moderation decision. The customer can see the reason.
- **Add and Edit** pages place Cancel and the primary action beside the title. Check all tabs before confirming. On Products, choose Primary in Images, save and reopen the product to check the order. Use Save draft for an email draft and Save template for the existing publication flow.
- On the storefront, select a thumbnail or open the main photo. Navigate with arrows, thumbnails, keyboard or a horizontal swipe. Close with the cross, Escape or the backdrop. The selected image remains on the product page.

## 29 December 2026 | Media, orders and email

**Edit Product > Images** shows saved files separately from pending uploads. Select new files together. Give them descriptive alt text and display positions. The primary selection wins over position. To replace an image, mark the old one for removal, select the new one and save together. Confirm the submission, check the persistence message and reopen. After a validation error, reselect the files. Existing images remain until a successful save.

Use JPEG, PNG or WebP up to 4096 pixels per side and 5 MiB per file. The final gallery may contain ten images. A lower server limit takes precedence. A file rejected by PHP never reaches the encoder. Contact the environment owner if the displayed server limit is too small.

**Operations > Orders** opens a table. Filter by number or customer name, payment, canonical status, split, tracking, customer or seller ID and dates. Select a sort order and page size before applying. The status wording comes from Order Statuses. View order opens a separate page. Staff see only the documents, addresses, notes and actions their access permits. Use the existing shipment, cancellation and case forms. Historical amounts, line items and payment records remain read-only.

**Administration > Email Templates** lists email revisions. Search by name or event. Add opens the event selector. Load event before editing. Edit event uses the newest draft when newer than the published version. The recipient is fixed by the event. Insert only the listed variables. The formatted editor permits p, strong, em and br without attributes. Check the synthetic preview, enter the current admin password and save a draft. To publish, enable the override and use Save template. Disabling an override restores applicable defaults. Invoice events allow the attachment to be switched off. The setting never issues a document or authorises a recipient. Use Notifications for delivery history and existing retry controls. Escalate uncertain sends for review.

**SEO** uses homepage settings, catalogue metadata and the existing published content editor. Use a distinct title, an accurate short description, stable slugs and descriptive alt text. Verify the actual seller offer and stock before making availability claims.

## 28 December 2026 | Catalogue and order administration

Open Products and choose Filter to search or sort. Apply Filters keeps the criteria for paging. Use Clear Filters to start over. Each variant lists its own seller offers, SKUs and INR prices. Stock appears only for authorised staff. Missing inventory differs from zero stock.

Choose Add Product to create an administrator draft. Enter a name, unique slug and active category. The first variant defaults to Standard. Supply optional attributes as a JSON object keyed by the category's attribute slugs. No seller, price, offer or stock is assigned. Select Submit for review when the draft meets the category requirements. Use Review for a decision, homepage placement, offer suspension or the inventory link. Edit preserves ownership and publication state. Existing variants and seller offers are read-only on this form. Changes to an approved product are immediately visible.

Images accepts up to ten JPEG, PNG or WebP files, each at most 5 MB and 4096 pixels on either side, subject to the server request limit. Select multiple files together. Set alt text and choose Make primary. Save and confirm. Use Order on saved images to reorder, lowest first. Remove and upload together to replace. Re-select files after validation errors. Categories and brands accept one image up to 2 MB. Check the public result after a refresh.

Under Operations, Order Statuses manages labels only. Add maps a label to an unconfigured system state. Edit changes the label, colour, description and sort position. Deactivating a label restores the default wording. The state still appears in Orders and remains filterable. The edit page shows recent staff changes. No order transition or financial action occurs.

﻿## 28 December 2026 | Reviewing the customer storefront

Use existing catalogue and storefront settings. Check the configured logo, hero text, both action labels, promotions and footer links in the isolated preview. Active root categories and their active children appear in the department menu. Check the full catalogue for categories outside the compact menu. Use readable images that work inside a consistent frame. Missing category art falls back to a symbol and missing product media to an initial.

Publish only approved products with valid seller offers and available stock. A single eligible offer can show Add to bag. Multiple offers lead to product selection. Product specifications use saved variant attributes. Cart totals show merchandise before checkout adjustments. The quoted review and payment steps govern delivery, tax and discounts. Resolve configuration warnings through the approved workflow. Never bypass a payment block.

# Admin panel guide

## 28 December 2026 | Lists and forms

Use Default order to restore the original sequence on staff, customer groups, fields, locations and content. Choose A to Z, Z to A, newest or oldest to override it. Reset filters clears the current search.

Search the list and choose 10, 25, 50 or 100 records where available. A new search starts on the first page. Open Add New or Edit to enter changes. Cancel returns without saving. Required fields carry an asterisk. A confirmation dialog appears for changes that require approval.

Choose a category parent by name or select Root category. Open an existing category to manage mappings and eligible homepage placement. Under Customers, open Manage customer groups for group settings and Configure customer fields. Staff access shows the permissions attached to each role. An administrator cannot use the edit page to change their own access.

Choose a content type before adding pages, questions or banners. Use New marketplace rule for tax, shipping or coupons. Return to the GST list to reuse an existing class. Save a campaign or voucher draft only in authorized simulations. Existing approval rules remain in force.

## 28 December handover checks for authorized QA fixtures

Use only the isolated QA environment. Finance needs an approved, unused marketplace allocation matching the draft amount exactly. A different staff account must have requested the draft. Customers receive a generic inbox notice. My orders shows the test code once. If the reveal is interrupted, verify the recipient and use the finance recovery control on an unused claim. Recovery invalidates the old code first.

After reveal, reload My orders to simulate a split against an owned INR order. Enter the order ID and voucher component in paise. The displayed other component is simulated. No order payment, seller entitlement or external refund changes. Compare the balance with the administrator ledger. For a full eligible reversal, use the original ledger entry. Partial returns, expired instruments, tax, shipping or seller allocation issues require finance review. Do not create a second request to bypass review.

The campaign page groups simulated provider outcomes without recipient details. Transient events preserve consent. Permanent bounces and complaints suppress marketing. Security email remains separate. A missing receipt stays quarantined. System health shows configuration and reconciliation checks. Missing owner or retention declarations require an actual operational decision. Never enter secrets in these declarations.

## 27 December 2026 | Isolated simulations

**Replacement.** A verified buyer can request a quantity from an eligible delivered item in My orders. This holds the entire line against another remedy. In Orders, operations staff review the request and confirm approval with their current password. The original seller enters a unique shipment reference such as QA-123 under Orders. The shipment label appears after the stock commitment. Stop on a review state and reconcile inventory. A refund does not authorize dispatch.

**Voucher.** A super administrator saves a dated INR draft with an explicit expiry. A separate finance administrator uses the approved synthetic funding UUID and their current password. Check the liability in paise. Only the verified recipient can reveal the test code in My orders. The code appears once. Never copy it into support notes. Finance can cancel an unused simulation. These controls require the isolated QA environment.

**Campaigns.** Obtain explicit opt-in. Only an active cart with 24 hours of inactivity and no open checkout qualifies. The limit is one reminder per cart and one per customer per rolling seven days. Unsubscribe immediately suppresses further marketing. For an uncertain simulation choose Check capture receipt and confirm your password. Missing proof leaves the delivery in review. Do not requeue an uncertain request.

A synthetic voucher preview belongs to the administrator who requested it. If another administrator receives a conflict, check the original delivery and audit record. A preview neither issues a voucher nor sends a redeemable code.

Use the bottom sidebar control on desktop or Menu on mobile. Tab to a section and press Enter to toggle it. Account opens My profile and Sign out. A missing section can reflect your role. Access checks also run on the server.

Finance users can filter Overview by order creation dates. The comparison defaults to seven calendar days ending today, including the partial current day. A custom range compares with an equally long immediately preceding range in the displayed application timezone. Other cards retain their own labels and filters.

Gross merchandise value sums order subtotals before discounts and returns. Order totals include tax and shipping. Recorded marketplace revenue is ledger commission including reversals. Seller earnings are ledger amounts less commission, separate from balances after payout reservations. Refunds are reported from refunded adjustments. Avoid subtracting a reversal twice. Net merchandise sales would require item discounts and merchandise-only reversals excluding tax and shipping. The comparison does not report that figure.

## Visits and conversion

Finance dashboard comparisons count sessions starting in each date range in the displayed application timezone. A session converts once when any linked quote results in an order, including later online confirmation. Cancellations and refunds do not reverse placement. Divide converted sessions by measured sessions. A missing denominator shows no data. People online counts sessions seen within five minutes, not unique people. The earliest observation does not guarantee continuous coverage.

Measurement is off by default. After privacy review and migration, MARKETPLACE_MEASURE_VISITS=true enables production HTTPS tracking. An opaque Secure HttpOnly cookie expires after 30 idle minutes. Only a hash and timestamps are stored for visits. Quote links can indirectly identify customers and need restricted access and a retention policy. Eligible storefront page views exclude web staff sessions, known bots, prefetches and DNT or GPC signals. Unidentified automation and clients refusing cookies can skew counts. Local and testing environments do not contribute production data.

## Catalogue filters

Use Categories or Brands to find active or inactive entries. Attributes offers a filter for use in search facets. Choose alphabetical or creation order, then Search. Pagination retains these selections. Reset filters restores the full authorized listing.

Under Products, combine a category or brand ID with an exact barcode, seller ID or SKU. Seller and SKU must describe the same offer on the matching variant. Results show the entire matching product and its related offers for comparison. Filtering does not alter offer data.

## Customer groups

Under Customers, super administrators can open Manage customer groups to create or edit a name, description and status. Making a group the default replaces the previous default. Unassigned customers follow the current default. Changing the default does not change explicit assignments. Inactive groups retain assignments and cannot receive new ones.

Staff with both customer view and update permissions can select an active group or Follow default for an eligible customer. Confirm the update. Refresh after a conflict before reapplying a change. Filter by group to see matching customer counts. This does not authorize marketing, apply discounts or change account roles.

Under Attributes, enter the exact group name and value type to narrow a catalogue search. Group labels are stored per attribute.

Administrators with customers.view and reports.view can export the applied customer filters as CSV or XLSX. Each nonempty group has a customer total and suspended count. Suspended customers are already included in the total. Downloads exclude names of individual customers, addresses and email. Each export request is audited.

## Configuring customer fields

Super administrators with both customer permissions can open Customers, expand Manage customer groups and follow Configure customer fields. Create a field in the registration, profile or address context. Select and radio options use one line per distinct choice. Lower positions appear first. Fields start inactive unless activated. Preview changes on an isolated instance before requiring answers. Required checkboxes require affirmative selection. Number fields allow six decimal places. Dates use YYYY-MM-DD. Never ask for credentials, payment data or unnecessary personal details.

A label, context, type and choice list stay fixed once saved. To replace a definition, deactivate it and create a distinct label. Deactivation hides stored answers. Reactivation makes those answers available again to the same account in the original context. Registration answers are not returned by the public definition endpoint. Existing assignments are separate from group membership.

## Product measurements and returns

In Settings, select the length and weight units and confirm with your current password. Product variant details convert recorded millimeters and grams for display, rounded to six decimal places. Missing measurements are omitted. Centimeters and kilograms are the defaults. Catalogue values, shipping quotes and transaction currency stay unchanged.

For each return reason select inactive, active with optional details, or active with required details. With no active reasons the existing free-text workflow applies. A coded request records the code, label and any details together in its history. Changes do not rewrite existing reasons. The existing free-text API remains available. Selecting a reason does not approve a return or trigger a refund.

## Order exports

Open Orders and apply filters before downloading. The CSV and Excel links require orders.view, finance.view and reports.view. Each matching order appears once. A seller filter identifies matching orders, while totals include every seller in those orders. Customer addresses and payment credentials are excluded.

## Voucher drafts

Finance staff with finance.view can open Finance and then Voucher drafts. Only super administrators with finance.reconcile may change drafts. Enter amounts in INR paise, supply a planned issue date, optional expiry and recipient email, then confirm with the current password. Recipient email is encrypted and omitted from listings. Drafts start disabled. Enabling a draft does not issue a voucher, send a message or create financial value. The random identifier is discarded after hashing and cannot be retrieved. There is no live redemption route. Do not enter real recipients during testing.

Filter by draft ID or state. Redemption history is read-only. The displayed unused amount is a draft calculation and is never a payable balance. Funding, liability, tax, expiry and refund policies still require approval.

## Store directory and display labels

Under Settings, open Manage store locations. Enter a unique lowercase code, public name, street address, public contact details and operating hours. Blank ownership creates a marketplace location. For a seller location use the ID of an approved seller. The owner and code cannot change. Confirm with your password. Set inactive to remove a location from the directory. Seller suspension also hides the location from the public directory. Public locations are available through Store locations in the footer.

Under Stock and order display labels, configure a caption, description and position. The order filter retains its original four status keys. Disabled overrides fall back to their standard captions. Order filter positions control listing order. Stock quantity is always calculated from existing balances. Display preferences cannot alter an order, stock quantity, tax or shipping amount.

## Orders, catalogue and regional settings

In Orders, expand the matching order. Operations and super administrators with order viewing and management rights can publish a permanent plain-text message to the registered buyer. Check the order number and confirm publication. The buyer sees the message in account order details. Use the private note form for staff discussion. No external message is sent.

In Products, use Catalogue CSV or XLSX for the filtered product list, newest first. Reports access is required. The metadata importer accepts a separate UTF-8 CSV with header `id,meta_title,meta_description` and up to 100 unique approved product IDs. Blank cells clear metadata. Review all rows before confirming. A conflict or invalid record rejects the batch. This tool cannot change offers, prices, inventory or approval.

In Settings, enter one directory choice per line for countries, states, zones and service languages. Select these values when editing a store location. Removing a choice preserves existing locations. Return labels are display text only. No label issues credit or dispatches a replacement.

Marketing requires super administrator access with role management, customer and report permissions. The group filter applies to current subscribers. The date range applies to email delivery records across all groups. Neither report grants permission to send a campaign.

### Consent and previews

Customers can select Unsubscribe from marketing in Notifications without changing other preferences. To block future opt-ins, use Marketing, expand Suppress marketing for the matching account and confirm with your current password. Release leaves marketing off. The customer must explicitly opt back in. Essential notices remain separate.

In Notifications, select an email draft topic and load settings. Use only the listed variables and plain text. The preview uses synthetic values. Saving retains an inactive revision. Drafts cannot activate campaigns or change verification and password reset messages.

## Marketing drafts and consent

In Notifications choose Marketing or Abandoned cart and save an inactive email revision with a name, a single-line subject and all required body variables. Optional HTML accepts only p, strong, em and br without attributes. In Marketing open Campaign drafts, select the version and optional active group, enter a unique campaign name and confirm with your current password. Later edits do not change that draft. Test in memory uses synthetic content and never contacts subscribers. Archive disables further tests.

Review current eligible subscribers shows current consent, not past membership. A disabled target group makes this link unavailable. Choose Cart inactivity before to review candidate carts in application time. An empty result does not prove there are no abandoned carts. No reminder is scheduled. Staff with audit access can open Customer consent changes and filter by actor. The history starts with recorded customer changes. Administrative suppressions are separate and releasing one does not restore consent.

## Seller groups

Staff with seller view and approval permissions can create a named group in Sellers. Open a seller, select Change seller group, choose the group or Unassigned and confirm with the current password. Refresh after a stale edit. Use the Seller group filter to narrow the list. Grouping is administrative only and changes neither commissions nor access rights. Staff cannot group a seller they belong to.

## Test a saved email

Under Notifications select an event and Email, then load settings. After saving, check the revision number and enter your password under Test saved email in memory. This action renders the stored subject, plain text and optional formatted body using sample values. Unsaved edits are excluded. The mailbox exists only for the request. Testing creates an audit entry and does not activate the revision.

## Queue a campaign simulation

Under Marketing, open Campaign drafts. Review the current eligible subscribers and enter a customer ID in an unarchived draft. Confirm Queue simulation with your password. The ID checks eligibility only. A worker uses the pinned content with sample values and an in-memory mailbox. No customer address is used for delivery. One simulation is allowed per draft and customer. Use a separate draft for a new test.

For an abandoned cart simulation, the cutoff is midnight on the draft creation date in application time. Review current eligible subscribers opens that date in the report. Changing the report filter does not change the draft. The cart must be active, nonempty and older than that cutoff, including item and checkout updates. An open checkout excludes it. The worker checks again and suppresses a converted cart.

Refresh the draft to check totals. Queued means waiting for the configured worker. Captured in memory means the simulated transport accepted the test. Suppressed means the audience, consent or draft no longer qualified. A transient failure can retry. These results are separate from actual delivery statistics. No automatic cart reminder is enabled.

## Dashboard comparisons and ledger lookup

The selected period defaults to seven calendar days through today. The previous period has the same number of days immediately before it. Recorded commission belongs to the order creation period and includes later ledger adjustments. A missing ledger is not evidence of zero revenue. Low stock is counted by offer after reservations and damaged quantities.

Use Event Key in Finance ? Ledger to find an exact ledger reference. CSV and Excel links retain applied filters. Apply the filters before downloading. The end date cannot precede the start date.

## Visit comparisons

Overview shows visit cohorts in UTC. A visit counts as converted once when at least one linked checkout produces an order. The order can occur later. People online counts recently active sessions, not identified people. A session leaves this count after five minutes without activity. After 30 minutes without activity a new visit starts. Missing coverage is not a zero conversion rate.

Finance filters use exact provider and transaction references, payout request keys or adjustment kinds where those columns are available. Apply the filter before exporting.

## Statements and issued documents

Under Finance select Settlements and open Seller statements. Each statement compares the linked ledger amounts, seller, fees and claims with the stored total. A mismatch requires review and prevents approval. Approved matching statements offer CSV and XLSX in INR minor units. Approval and download do not transfer money.

Use Issued Invoices, Credit Notes or Order Summaries to search existing document versions by number or order ID. Obtain an authorized document from its order. An absent record means no matching version was found, not that tax is zero.

## GST review

Open Finance and select GST Review. Filter by order status and creation dates before downloading CSV or Excel. The report includes cancelled and unpaid orders. Each row uses the recorded tax total before credits. A blank component means pricing could not be verified. Check original documents for seller details and HSN warnings. A matching amount does not establish GST compliance. Issued invoices and credit notes also accept a seller account ID. Consolidated order summaries cover the whole order.

## Stock filters

In Settings change the stock label positions to control the order of availability choices under Inventory. A disabled custom label falls back to the standard wording. Available units exclude reserved and damaged stock. The filter also applies to CSV and Excel downloads.

## Seller GST

Select Seller GST under Finance. Filter by seller account, order ID, seller order status and creation date. The row includes historical item and shipping tax before credits. Export the current selection as CSV or Excel. Compare component sums with GST Review for the same order. Never combine the two reports into a single tax total. The seller details warning checks all lines in the order.

## Reviewing credit notes

The configured Credit issued label appears only when the issued credit note matches the adjustment and document evidence. Unreadable or inconsistent snapshots retain the review warning. This label never initiates a credit or marks a transfer as complete.

Open Finance and select Credit Notes. Credit and tax amounts appear as positive INR minor units. The register checks the issued document against the seller order and recorded adjustment. A review warning leaves credit amounts blank. Check the original document and adjustment before using those records. Count only the applicable version and verify payment separately.

## Downloading invoices and credit notes

Open Orders and expand the matching order number. Check the seller order number before selecting Download seller invoice or the credit note for the adjustment. Keep downloaded PDFs private. If a historical document needs review, report the order and adjustment IDs for reconciliation. Do not issue a replacement from current prices.

## Invoice GST reconciliation

In Finance, open Invoice Gst. Filter by seller account, order ID, seller order status or seller order creation dates. Each seller order includes the latest version of its invoice and each associated credit, even when the credit was issued after the selected creation period. Read amounts in INR paise. Net GST equals invoice GST less credited GST. The page totals cover reconciled rows on that page. Filtered CSV and Excel include every matching page and preserve review flags.

A dash is not zero. For review rows check the original seller invoice, the finalized adjustments and the corresponding credit documents. A credit document does not prove that a refund was transferred. Use payment reconciliation separately. This operational report does not determine statutory reporting periods.

## Reviewing seller payables and ledger entries

Open the seller balance to check available, pending and reserved amounts in INR. Resolve any withheld balance before making an adjustment. Use Seller ledger and filter by entry type, event key, seller, seller order, statement ID or dates. Amounts in the ledger are paise. Page net equals signed amounts less commission. CSV and Excel cover all filtered pages and include the current claim reference. Rejected claims remain in statement history. View payout references on the seller balance with payout permission. They apply to the account, not individual sales. Never retry an adjustment with a new reference without first reconciling the original.

## Preparing a settlement

Open Settlement statements from the seller balance. Select eligible orders on
one page, choose Preview selected orders and check the ledger IDs, amount,
commission and net. Preview again if you change the selection. Preparing
claims the entries. A different reviewer must approve with a password and
reason. Rejecting releases the claims but preserves the statement. Recheck
eligibility if the preview changes. Approval is reconciliation only. It does
not send money or change payout reservations.

## Reviewing payments and seller balances

Open Finance and select Discrepancies. Inspect transactions and refund adjustments.
Open a review with a reason and your password. After the underlying records agree,
return to Discrepancies and resolve the review. The payment report retains the history.
Use the ledger adjustment form for an authorized correction. Reuse the reference
UUID when retrying and check the ledger before submitting another correction.

On the seller balance screen choose the inclusive dates for a CSV or Excel statement.
Amounts use paise. Refunded reversals are already included in reversals. Approved
settlements summarize earnings. Requested and approved payouts reserve money.
Rejection releases the reservation. Check the masked account before any decision.
Approval does not transfer funds.

## Comparing financial reports and downloads

In Finance, choose Earned Commissions to review signed amounts, commission
and net earnings. Commissions lists rule definitions. Choose Settlements or
Payouts and filter by seller, status and creation date. The last date is
inclusive. Apply filters before downloading. Use the filtered CSV or Excel
link for detail rows. Use CSV with totals or Excel with totals to include
summary rows across all pages. Do not add summary rows to the detail again.

Check the currency, included count and excluded count. INR figures marked
minor are paise. Requested and approved amounts reserve funds. A rejected
payout does not reserve funds. Payment attempts are grouped by reconciliation
result. A seller filter excludes shared payments. Use the order filter for
an authorized review of a multi-seller transaction.

Invoice GST groups seller orders by creation date and includes subsequent
issued credits. Open the invoice and credit note registers to investigate
excluded rows. Missing amounts are unknown. Never interpret them as zero.
CSV can show a protective apostrophe before formula-like text. Excel displays
the literal value without running a formula.

Seller owners can open Reports, select commissions, settlement batches,
payouts or reconciliation and run a dated report. Reconciliation shows
which ledger entries have a statement claim. CSV and Excel downloads include
filtered totals where available. Settlement eligibility is separate from
approved batches.

## Filtering by day and seller

Use UTC calendar dates. Enter the same date twice for one day. Leave either
end blank for an open range. Apply the filters before downloading. Inventory
uses the stock update date. The overview uses order creation dates. Its
comparison defaults to seven days, while undated order totals cover all dates.

A seller account ID limits whole-order financial comparisons to orders
belonging entirely to that seller. Use the ledger or Invoice GST to include
the seller's portion of shared orders. The operational Orders list shows
whole orders containing that seller. Other dashboard counters remain global.

## Sales and statistics

Open Sales reports with report and order viewing permissions. Select the grouping, inclusive UTC dates, seller ID, category and seller order status. A parent includes its descendants. Choose the sort and apply the filters before using CSV or Excel. Each file covers all pages and includes totals by currency. An order may appear in multiple groups but counts once in the currency total. Customer reports require customer viewing permission and omit guest orders.

Use Inventory to review low stock and open Movement history for a selected offer. Stock dates filter the last stock update. Movement downloads include the full history of the selected item. Overview provides conversion downloads without seller filtering. Marketing provides email outcome downloads across all groups for the selected dates. Reviewing inactive carts sends no reminders.

## Shipping rules and parcel tracking

Open Shipping rules as an operations administrator with order management access. Use a six-digit PIN or * for the default. Set serviceability, charge, optional state and free-shipping minimum, plus the GST rate and mode for serviceable rules. Confirm the marketplace change with your password. Search by exact code and seller ID to inspect seller rules. Seller owners maintain their own settings.

An exact PIN takes priority over the default in each scope. A marketplace denial blocks delivery even if a seller allows the destination. The seller rate takes priority when present. Each seller qualifies for free shipping separately on their discounted merchandise value. Check the quote again after an address or rule change.

In Orders, combine the seller ID with the seller order number or tracking number. The filters must match the same seller group. Open the matching order to inspect all groups, payment attempts, address snapshots and the status history. A shared order retains its full order total.

Sellers with order management access can assign packed units to separate parcels and correct a created parcel before dispatch. Dispatch individual parcels while units remain. Use Mark shipped for the final dispatch, then Mark delivered when the seller group has arrived. Operations staff can also correct in-transit tracking. Expand the parcel, enter its carrier and tracking number, save and confirm. Reload after a conflict. Delivered parcels are locked. Corrections appear in the order history.

Registered buyers open their order details. Guests request a code using their order number and checkout email, then use the same browser session to view the time-limited result. A courier link is available only for configured carriers. Recording a shipment does not book a courier or verify delivery externally.

## Coupon eligibility and redemption

Open Coupons to create a marketplace code or filter by seller to review seller codes. Use a unique code across all sellers. Enter the validity window with a UTC offset. The start is inclusive and the end is exclusive. Choose a fixed amount or a percentage, then set the minimum eligible subtotal, maximum discount and redemption limits as needed.

Each populated restriction must match. Within a list, any listed ID qualifies. Customer and active group lists are for marketplace administrators. A signed-in customer without an assigned group uses the active default group. Seller owners can target categories, products they offer and their own offers under Shipping and coupons. Their discounts apply only to their own eligible items.

The buyer can apply one code per checkout. Review the discount before placing the order. Placement checks eligibility and remaining uses again. Review redemption history and coupon reports before investigating a limit. Later rule changes do not reprice an existing order or its refund.

## Homepage collections

Open an active top-level category or approved product to set its homepage position. Lower numbers take priority during the scheduled interval. Clearing the position removes the schedule. The first four root categories supply collections, each with up to four available products from that category and its immediate children. Empty sections stay hidden. Product priority also applies inside collections. Check inventory, seller approval and the schedule if an item is missing.


## Inventory and catalogue navigation

From Inventory choose Movement history for the offer and use the CSV or Excel links for the complete history. Users with catalogue access can open the exact product or variant. Product ID and Variant ID filters also apply to catalogue exports.

Under Products, Import approved product metadata accepts a UTF-8 CSV up to 256 KB and 100 rows. Use id,meta_title,meta_description or append a fourth column called description. Quote commas inside fields. Blank fields clear values. Omit the fourth column to preserve existing product descriptions. Use each approved product ID once. A missing, unapproved or self-owned product prevents the entire import.

## Notifications and delivery review

Select an event and channel, then load settings. Order confirmation, shipment (including partial shipment), delivery and cancellation can override the general order template. Return request, return acceptance and completed refund can override the adjustment template. Seller approval can override the account template. A disabled event uses the active family override or the configured default. Return acceptance does not establish a refund. Approval of a payout does not establish a transfer.

Preview the subject and body with sample values. Formatted previews support p, strong, em and br without attributes. Blank HTML uses plain text. Draft email fields are for review and memory tests only. Use Only this event family to narrow deliveries. Totals precede the status filter. Marketing simulations never establish provider delivery. Retry only failed in-app messages after checking the cause. Resolve uncertain external submissions with the provider before any manual action. Customers and sellers can manage their own preferences in Notifications.


## Marketplace settings

Super administrators can review the ten most recent versions under Recent settings changes. The history shows staff IDs and changed field names. Reload before resubmitting after a version conflict. Omitting an optional field preserves its value. Clearing a contact field explicitly removes it. Logo and favicon uploads must meet the displayed format and size limits.

Checkout pauses affect quote options and new placements. They do not change existing orders or enable a payment method disabled by deployment. The maintenance notice is public. Keep internal operations details out of it. Display units and directory labels leave stored measurements and tax rules unchanged.


## GST rule dates and offer assignments

In GST rules, use the offer ID and enter the approved HSN, mode and rate. Filter by tax class to find an existing assignment, then choose Reuse class from offer to copy the terms to a new offer. Confirm the destination, dates, HSN and rate before saving. Each offer remains independent. To replace a rule use Edit instead. A destination state restricts the offer rule to that state. Blank dates leave the corresponding boundary open. Use an explicit UTC offset, for example 2027-01-01T00:00:00+05:30. The start is inclusive and the end is exclusive. Replacing a rule takes effect immediately. A future start does not retain the previous rate until that date. An unmatched offer blocks placement, even if its intended rate is zero. Verify the saved offer and re-quote after changes. Historical orders retain their original pricing. Checkout is INR only. Do not infer a currency conversion from a separate reporting currency.

## Campaign review

Filter simulation results by the draft's target group and the date the worker request was created. Compare the number of records with worker attempts to identify retries. Group membership and consent can change after queuing. Suppression is a valid outcome. These totals exclude provider email delivery and are not proof of customer contact. Under Marketing, use the separate dated email export for recorded provider outcomes.

## Operating checks and recovery

Super administrators can open System health to inspect queue counts and the oldest ready job. Delayed jobs have a future availability time. Reserved jobs may still be running. Check the worker service and investigate failures before retrying. Use log severity counts for triage and keep raw logs private. The scheduler writes a heartbeat each minute. After three minutes without a tick, check the host schedule and shared cache. A tick does not establish that individual tasks succeeded.

Backup time applies only when deployment scheduling is enabled. The application archive requires a dedicated key and ZIP encryption support. Creation checks the encrypted manifest and file hashes. Database dumps require MySQL and a compatible client. Protect private SQL files with encrypted storage and keep keys separate. Do not rely on file size or a successful command alone.

For an authorized recovery drill, use only synthetic fixtures in a new isolated instance with no production access. Restore the SQL dump into an empty QA database. Compare migration count, table counts, keys, indexes, settings, notification states and financial snapshots. Extract the application archive into an empty private QA directory, compare every file to the encrypted manifest and reject missing or changed entries. Keep external integrations disabled. Record the results and stop the temporary server. Escalate discrepancies before any release decision.

## Transactional email revisions and payment and seller notices

In Notifications select payment_confirmation or seller_registration. Save inactive to disable future messages. Enable only after reviewing the subject, formatted preview and required variables. Delivery requires verified email and recipient preference. Changes apply to new notices only. Queued emails retain their name, subject, plain text and optional HTML on retry. A missing or unsafe subject uses Order update. Earlier queued messages retain plain text.

## Account templates and verification

Registration welcomes go to opted-in customers on first email verification. Verification and password reset are security messages. Use :link once in the plain body and once in any formatted body, separated from other words by spaces. Leave it out of the subject. The system supplies the signed or reset link and expiry warning. Disable the override to restore the usual security message.

## Finance currency directory and reporting timezone

Under Settings, choose the financial reporting timezone and enter currency display names one per line, for example INR Indian rupee. Omit a line to remove its label. Finance creation dates and filters use the selected zone. CSV and Excel exports keep original timestamps. Codes and amounts remain unchanged. Checkout uses INR.

## Consolidated email and finance verification

Keep voucher drafts unissued. Campaign captures use a local mailbox and do not establish delivery. Confirm replacement dispatch separately before relying on a status label. Production campaign delivery, real voucher redemption and release are still blocked.

## Synthetic voucher and campaign queue safeguards

For an enabled synthetic voucher within its validity dates, select Test voucher email after saving a named gift voucher email with a subject. The test uses sample data and is recorded once. It does not issue funds or decrypt a recipient. In Campaigns, confirm the eligible customer and optionally set the simulation time in application time. Check the next five-minute recovery run, worker status and simulation outcome. Never replay an uncertain submission without reconciliation.

## Operations and return authorization checks

Health shows the most recent completion on the configured database or Redis queue when shared cache is available. An idle worker may have no recent completion. Confirm the supervisor separately. A refund approval cannot authorize a replacement shipment. Escalate replacement requests for a documented decision.

## Final local verification and unresolved authorizations

Review scheduled simulations in Campaigns. Missing approval data or revoked permissions suppress pending tests. An outcome marked review requires reconciliation. Voucher previews remain synthetic. The preflight command checks configuration only. Require separate host and restore evidence before release.

## Notification failures and recovery, 26 December 2026

In Notifications select Email and filter by review. An exception during submission or an interrupted email worker can leave delivery uncertain. Automatic recovery leaves these rows untouched. Record the delivery ID, attempt count and time. Ask the authorized operator to reconcile the provider outcome before considering a new message. The manual retry control is limited to failed in-app notices.

A cancelled queued submission can retry with its original revision while the recipient remains eligible. After the retry limit inspect the failure before taking action. A signed-in customer may see a temporary verification error if submission cannot be confirmed. Reset and OTP screens keep the same response for eligible and unknown accounts. Neither response confirms delivery. Never ask for a verification link, reset token or OTP.


## Working with admin tables

Use Filter to open the criteria and records-per-page controls. Apply filters before navigating pages. Export buttons appear on supported screens. Check which filters are active before exporting. On a narrow screen, scroll inside the table to see later columns. Keyboard users can focus the table region and scroll with the arrow keys.

- Inventory groups each SKU with its seller and offer ID. The Stock column separates available, on-hand, reserved and damaged units. Reconciliation shows active reservations and the latest count. Use Movement history to inspect a single offer. Product and variant links depend on access.
- Products keeps Edit and Review in the row. More actions opens the preview option and, for approved products, the storefront link. Close a preview with Escape. Import accepts the existing metadata CSV format. Confirm only after checking the selected file.
- Seller review opens within the row. Staff access includes a separate permission table. Orders contain payment attempts, line items, adjustments and status changes. Review permissions and financial safeguards still apply.
- Campaign drafts keep their simulation and archive controls under More actions. Check the selected row and recipient before confirming.


## Coupons and image uploads · 31 December 2026

Overview opens Catalogue by default. Other pages open their own section. Only authorized links appear.

Open Operations → Coupons. Filter by exact code, scope, seller ID, status or discount type. Active reflects the saved switch. Check the dates and offsets separately. Redemption history covers the current page of coupons. Scroll inside the table on smaller screens to reach Actions.

Use Add Coupon or Edit on a marketplace row. Enter INR amounts or a percentage and timestamps with offsets. Leave optional restrictions blank to allow all. Check the tax reduction choice. Enter your password, save and confirm, or Cancel to return. Reload after a revision conflict. Sellers manage their own coupons.

Super administrators with settings permission can change Administration → Settings → Media & Uploads. Enter a whole number from 5 to 10 MiB, save with the current password, confirm and reload. Use JPEG, PNG or WebP up to 4096 pixels per side. Keep at most ten product images. A smaller batch helps with total request limits. Reduce individual files exceeding the PHP ceiling until the server is reconfigured.


### Managing the shared image limit

Open Administration → Settings → Media & Uploads at http://localhost:8000/admin/settings on the local Laravel server. A super administrator with roles.manage can enter a whole number from 5 through 10 MiB. The default is 5. Enter the current password, choose Save settings and confirm. Reload to verify the saved value. Refresh upload pages that were already open. Subsequent requests read the new setting without restarting Laravel.

The same limit applies to admin and seller product galleries, categories, brands and desktop and mobile storefront banners. Lowering the limit keeps saved images intact. Logos, favicons, seller documents, return evidence and bulk CSV files retain their own limits. One MiB is 1,048,576 bytes.


### Clothing product preparation

Size and colour select a purchasable seller offer. Fabric, fit, pattern, sleeve length, collar, neck, wash care and occasion describe the garment. Disabled size choices have no available offer in the chosen colour. Confirm price and quantity after changing an option. Open an image to zoom or browse matching views. Untagged gallery images are shared. Clothing remains a proposal until the mapping and artwork are approved.

For the proposed collection use the five individual image requests per eligible product and one per category. Review the first front image before generating the rest. Check that seams, pattern placement, silhouette and fabric agree across views.


## Reviewing the clothing pilot

Compare the five product 001 WebPs and category photo in storage/app/catalogue-refresh/incoming. Check the collar, hem, fit, colour and lighting before approving the visual style. Pilot approval covers image production only.


## Limited catalogue imported locally - 1 January 2027

Local ecommerce_marketplace now contains the approved update to products 1, 4, 5 and 7 through 28. The 250 selected variants hold 1,790 units and the remaining 75 products hold 4,922. Total inventory is unchanged at 6,712. The limited package uses 136 of 447 images. The remaining 311 are deferred.

Open Products and search for Harbour Cotton Round Neck T-Shirt. The edit form shows the Veylan Loom product in Round Neck T-Shirts. Select Midnight Navy or Rust and S, M, L, XL or XXL on the storefront. Each colour has its own price and stock per size. Product 28 intentionally has three Burgundy views and one Ivory front. Do not add duplicate images or reallocate the source quantities. HSN 0000 and the retained test rates are synthetic. Do not use them for real sales.


## Customer management | 2 January 2027

Open Operations > Customers. Filter by ID, name, group or status. Apply filters before downloading CSV or XLSX group totals. On small screens, scroll inside the table to reach the eye and pencil buttons.

Choose View to see registration, verification, group and saved shipping or billing locations. Street lines stay hidden. Super administrators with order management access can see contact details and active custom answers. Order history and support links depend on separate permissions. Private staff notes are internal. Never enter passwords, payment details or tokens.

Choose Edit to change the group. Pick an active group or Follow default, then Save changes and confirm. An inactive assignment remains until you replace it. Cancel returns to View. Profile, address and custom answers are read-only. To suspend or activate separately, open Account access, enter your own password and confirm the customer ID. This does not save a pending group selection.
